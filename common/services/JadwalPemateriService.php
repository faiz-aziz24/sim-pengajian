<?php

namespace common\services;

use common\models\{Desa, JadwalMateri, JadwalPengajian, Jamaah, Kelompok, OperatorRoles};
use yii\base\UserException;
use yii\db\{ActiveQuery, Expression, Query};

final class JadwalPemateriService
{
    public const MUBALIGH_MATERIALS = ['ALQURAN', 'HADIS'];

    public static function eligible(string $type, string $level, array $territory, string $starts): ActiveQuery
    {
        $membership = match ($level) {
            'DAERAH' => ['d.daerah_id' => $territory['daerah_id']],
            'DESA' => ['k.desa_id' => $territory['desa_id']],
            'KELOMPOK' => ['jamaah.kelompok_id' => $territory['kelompok_id']],
        };
        $query = Jamaah::find()->innerJoin(['k' => 'kelompok'], '[[k.id]] = [[jamaah.kelompok_id]]')
            ->innerJoin(['d' => 'desa'], '[[d.id]] = [[k.desa_id]]')
            ->where(['jamaah.is_active' => 1, 'jamaah.status_jamaah' => 'AKTIF']);
        if ($type === 'LAINNYA') {
            return $query->andWhere($membership)->andWhere(new Expression(
                'TIMESTAMPDIFF(YEAR, [[jamaah.tanggal_lahir]], :tanggalAgenda) >= 17', [':tanggalAgenda' => substr($starts, 0, 10)]
            ));
        }

        $scopes = self::coveringScopes($territory);
        $roles = (new Query())->from(['r' => OperatorRoles::tableName()])->where('[[r.jamaah_id]] = [[jamaah.id]]');
        if ($type === 'CERAMAH') {
            $scopes[] = ['and', ['r.scope_level' => 'GLOBAL', 'r.role_type' => 'SUPERADMIN'], $membership];
            if ($level === 'DAERAH') {
                $desas = Desa::find()->select('id')->where(['daerah_id' => $territory['daerah_id']]);
                $scopes[] = ['r.scope_level' => 'DESA', 'r.desa_id' => $desas];
            }
            if ($level !== 'KELOMPOK') {
                $groups = Kelompok::find()->select('id')->where(['desa_id' => $desas ?? $territory['desa_id']]);
                $scopes[] = ['r.scope_level' => 'KELOMPOK', 'r.kelompok_id' => $groups];
            }
        } else {
            $roles->andWhere(['r.role_type' => OperatorRoles::MUBALIGH_TYPES]);
        }
        return $query->andWhere(['exists', $roles->andWhere($scopes)]);
    }

    public static function mubalighLabels(array $ids, array $territory): array
    {
        if (!$ids) {
            return [];
        }
        $roles = (new Query())->select(['r.jamaah_id', 'r.role_type'])->distinct()->from(['r' => OperatorRoles::tableName()])
            ->where(['r.jamaah_id' => $ids, 'r.role_type' => OperatorRoles::MUBALIGH_TYPES])
            ->andWhere(self::coveringScopes($territory))->orderBy(['r.role_type' => SORT_ASC])->all();
        $labels = [];
        foreach ($roles as $row) {
            $labels[$row['jamaah_id']][] = OperatorRoles::typeLabel($row['role_type']);
        }
        return array_map(static fn ($types) => implode(' / ', $types), $labels);
    }

    private static function coveringScopes(array $territory): array
    {
        $scopes = ['or'];
        foreach (TerritoryDirectory::FIELDS as $scope => $field) {
            if ($territory[$field] !== null) {
                $scopes[] = ['r.scope_level' => $scope, 'r.' . $field => $territory[$field]];
            }
        }
        return $scopes;
    }

    public static function available(string $type, array $territory, JadwalPengajian $schedule): ActiveQuery
    {
        return self::eligible($type, $schedule->tingkat, $territory, $schedule->waktu_mulai)
            ->andWhere(['not exists', self::conflicts($schedule)->andWhere('[[m.pemateri_jamaah_id]] = [[jamaah.id]]')]);
    }

    public static function validateAssignments(JadwalPengajian $schedule, array $territory, array $materials, array $unchanged): void
    {
        $byType = [];
        foreach ($materials as $row) {
            $id = (string) ($row['pemateri_jamaah_id'] ?? '');
            if ($id === '') {
                continue;
            }
            $old = $unchanged[$row['id'] ?? ''] ?? null;
            if ($old && $old->jenis === ($row['jenis'] ?? '') && (string) $old->pemateri_jamaah_id === $id) {
                continue;
            }
            $type = $row['jenis'] ?? '';
            if (!TerritoryDirectory::isId($id) || !isset(JadwalMateri::JENIS[$type])) {
                throw new UserException('Jenis materi atau pemateri tidak valid.');
            }
            $byType[$type][$id] = $id;
        }
        if (!$byType) {
            return;
        }

        // Serialize bookings for the same speaker before checking overlaps. The schedule transaction uses READ COMMITTED.
        $speakers = array_unique(array_merge(...array_values($byType)));
        $lockIds = array_unique([...$speakers, $schedule->created_by_jamaah_id]);
        sort($lockIds, SORT_REGULAR);
        foreach ($lockIds as $id) {
            if ($id !== null && !Jamaah::findForUpdate($id)) {
                throw new UserException('Pemateri tidak ditemukan.');
            }
        }

        foreach ($byType as $type => $ids) {
            $eligible = self::eligible($type, $schedule->tingkat, $territory, $schedule->waktu_mulai)
                ->andWhere(['jamaah.id' => array_values($ids)])->count();
            if ((int) $eligible !== count($ids)) {
                throw new UserException('Pemateri tidak memenuhi syarat jenis materi atau berada di luar wilayah agenda.');
            }
        }
        if (self::conflicts($schedule)->andWhere(['m.pemateri_jamaah_id' => $speakers])->exists()) {
            throw new UserException('Pemateri sudah bertugas pada jadwal lain di waktu yang bertumpang tindih.');
        }
    }

    private static function conflicts(JadwalPengajian $schedule): Query
    {
        $query = (new Query())->from(['m' => 'materi_jadwal_pengajian'])
            ->innerJoin(['j' => 'jadwal_pengajian'], '[[j.id]] = [[m.jadwal_id]]')
            ->where(['or', ['<>', 'j.status_kegiatan', 'CANCELLED'], ['j.status_kegiatan' => null]])
            ->andWhere(['<', 'j.waktu_mulai', $schedule->waktu_selesai])
            ->andWhere(['>', 'j.waktu_selesai', $schedule->waktu_mulai]);
        if ($schedule->id !== null) {
            $query->andWhere(['<>', 'j.id', $schedule->id]);
        }
        return $query;
    }
}
