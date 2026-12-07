<?php

namespace common\services;

use common\models\{JadwalPengajian, Jamaah, OperatorRoles, PpgCatatanRapor, PpgKelas, PpgNilaiPrestasi, PpgPeriode, PresensiJamaah};
use Yii;
use yii\base\UserException;
use yii\db\Query;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

final class PpgRaporService
{
    public static function member(PpgKelas $class, $id): array
    {
        $row = TerritoryDirectory::isId($id) ? (new Query())->from(['a' => 'ppg_anggota_kelas'])
            ->innerJoin(['j' => 'jamaah'], 'j.id=a.jamaah_id')->select(['a.id', 'a.jamaah_id', 'j.nama_lengkap'])
            ->where(['a.kelas_id' => $class->id, 'a.id' => $id])->one() : false;
        if (!$row) {
            throw new NotFoundHttpException('Generus tidak ditemukan pada kelas ini.');
        }
        return $row;
    }

    public static function report(PpgKelas $class, array $member): array
    {
        $scores = (new Query())->from(['i' => 'ppg_indikator_kelas'])
            ->leftJoin(['n' => 'ppg_nilai_prestasi'], 'n.kelas_id=i.kelas_id AND n.indikator_id=i.id AND n.anggota_id=:member',
                [':member' => $member['id']])
            ->where(['i.kelas_id' => $class->id])
            ->select(['i.domain_kode', 'i.kode_indikator', 'i.indikator', 'n.nilai'])
            ->orderBy(['i.urutan' => SORT_ASC, 'i.id' => SORT_ASC])->all();
        $domains = [];
        foreach (PpgMonitoringService::domains() as $code => $name) {
            $domains[$code] = ['name' => $name, 'rows' => [], 'filled' => 0, 'sum' => 0, 'average' => null];
        }
        foreach ($scores as $row) {
            $code = $row['domain_kode'];
            $domains[$code]['rows'][] = $row;
            if ($row['nilai'] !== null) {
                $domains[$code]['filled']++;
                $domains[$code]['sum'] += (int) $row['nilai'];
            }
        }
        $complete = (bool) $domains;
        $sum = 0;
        foreach ($domains as &$domain) {
            $domain['average'] = $domain['filled'] ? $domain['sum'] / $domain['filled'] : null;
            $complete = $complete && $domain['filled'] > 0 && $domain['filled'] === count($domain['rows']);
            $sum += $domain['average'] ?? 0;
        }
        unset($domain);
        $average = $complete ? $sum / count($domains) : null;
        $predicate = $complete ? PpgNilaiPrestasi::SKALA[(int) round($average, 0, PHP_ROUND_HALF_UP)] : null;
        $level = (new Query())->from('mst_ppg_jenjang')->select('nama')->where(['kode' => $class->jenjang_kode])->scalar();
        $staff = Jamaah::find()->select(['nama_lengkap', 'id'])->where(['id' => array_filter([$class->wali_id, $class->muballigh_id])])
            ->indexBy('id')->column();

        return compact('domains', 'complete', 'average', 'predicate', 'level') + [
            'wali' => $staff[$class->wali_id] ?? null,
            'muballigh' => $staff[$class->muballigh_id] ?? null,
            'presensi' => self::attendance($class->periode, $member['jamaah_id']),
        ];
    }

    private static function attendance(PpgPeriode $period, $jamaahId): array
    {
        $totals = array_fill_keys(array_keys(PresensiJamaah::STATUS_LABELS), 0);
        $afterPeriod = (new \DateTimeImmutable($period->selesai))->modify('+1 day')->format('Y-m-d 00:00:00');
        $rows = (new Query())->from(['p' => PresensiJamaah::tableName()])
            ->innerJoin(['j' => JadwalPengajian::tableName()], 'j.id=p.jadwal_id')
            ->select(['p.status_kehadiran', 'jumlah' => 'COUNT(*)'])
            ->where(['p.jamaah_id' => $jamaahId, 'p.status_kehadiran' => array_keys($totals)])
            ->andWhere(['>=', 'j.waktu_mulai', $period->mulai . ' 00:00:00'])
            ->andWhere(['<', 'j.waktu_mulai', $afterPeriod])
            ->andWhere(['or', ['<>', 'j.status_kegiatan', 'CANCELLED'], ['j.status_kegiatan' => null]])
            ->groupBy('p.status_kehadiran')->all();
        foreach ($rows as $row) {
            $totals[$row['status_kehadiran']] = (int) $row['jumlah'];
        }
        return $totals;
    }

    public static function saveNote(PpgKelas $class, PpgCatatanRapor $model, int $version, ?OperatorRoles $role): void
    {
        Yii::$app->db->transaction(function () use ($class, $model, $version, $role) {
            PpgKelasService::requireActive($class->periode_id);
            $class = PpgKelasService::lockClass($class);
            if (!PpgAksesKelas::teaches($class, $role)) {
                throw new ForbiddenHttpException('Catatan rapor dikelola pengampu atau pengelola kelas.');
            }
            self::member($class, $model->anggota_id);
            $stored = PpgCatatanRapor::findOne(['anggota_id' => $model->anggota_id, 'kelas_id' => $class->id]);
            if ((int) ($stored?->revisi ?? 0) !== $version) {
                throw new UserException('Catatan baru saja diperbarui oleh pengisi lain. Muat ulang rapor untuk melihat versi terbaru.');
            }
            $model->kelas_id = $class->id;
            $model->revisi = $version + 1;
            $model->diperbarui_oleh = Yii::$app->user->id;
            $model->diperbarui_at = date('Y-m-d H:i:s');
            if (!$model->save(false)) {
                throw new UserException('Catatan rapor tidak dapat disimpan.');
            }
        });
    }
}
