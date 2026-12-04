<?php

namespace common\services;

use common\models\{JadwalPengajian, Kelompok, OperatorRoles, PresensiJamaah};
use Yii;
use yii\base\UserException;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

final class JadwalPengajianService
{
    public const OPTIONAL_FIELDS = [
        'surat_alquran', 'ayat_alquran', 'materi_hadis', 'materi_ceramah',
        'pemateri_alquran_id', 'pemateri_hadis_id', 'penceramah_id',
    ];

    public static function selectedTerritory(JadwalPengajian $schedule): array
    {
        $field = TerritoryDirectory::FIELDS[$schedule->tingkat] ?? null;
        if ($field === null) {
            return array_fill_keys(TerritoryDirectory::FIELDS, null);
        }
        try {
            return TerritoryDirectory::resolve($schedule->tingkat, [$field => $schedule->$field]);
        } catch (UserException $exception) {
            return array_fill_keys(TerritoryDirectory::FIELDS, null);
        }
    }

    public static function canEdit(string $level, ?string $status, array $territory, OperatorRoles $role): bool
    {
        $allowed = TerritoryDirectory::levelsForScope($role->scope_level);
        if (!in_array($status, ['PLANNED', 'ONGOING'], true) || !isset($allowed[$level], $territory[$allowed[$level]])) {
            return false;
        }
        if ($role->scope_level === 'GLOBAL') {
            return true;
        }
        $field = TerritoryDirectory::FIELDS[$role->scope_level];
        return (string) $territory[$field] === (string) $role->$field;
    }

    public static function save($id, array $data): JadwalPengajian
    {
        $role = ScopeAccess::requireRole('PRESENSI');
        $level = $data['tingkat'] ?? null;
        if (!is_string($level) || !isset(TerritoryDirectory::FIELDS[$level])) {
            throw new UserException('Pilih tingkat pengajian.');
        }
        if (!isset(TerritoryDirectory::levelsForScope($role->scope_level)[$level])) {
            throw new ForbiddenHttpException('Tingkat pengajian di luar wewenang peran aktif.');
        }
        $territory = TerritoryDirectory::resolve($level, $data);
        ScopeAccess::requireTerritory($territory['kelompok_id'], $territory['desa_id'], $territory['daerah_id']);

        $location = $data['lokasi_masjid_id'] ?? null;
        if (!TerritoryDirectory::isId($location)) {
            throw new UserException('Pilih lokasi masjid dari daftar Kelompok.');
        }
        $masjid = ScopeAccess::requireRecord(Kelompok::findOne((string) $location));
        $locationOwner = match ($level) {
            'DAERAH' => $masjid->desa?->daerah_id,
            'DESA' => $masjid->desa_id,
            'KELOMPOK' => $masjid->id,
        };
        if ((string) $locationOwner !== (string) $territory[TerritoryDirectory::FIELDS[$level]]) {
            throw new UserException('Lokasi masjid harus berada di wilayah jadwal yang dipilih.');
        }

        return Yii::$app->db->transaction(function () use ($id, $data, $role, $level, $territory, $location) {
            if ($id === null) {
                $schedule = new JadwalPengajian([
                    'created_by_jamaah_id' => Yii::$app->user->id,
                    'status_kegiatan' => 'PLANNED',
                ]);
            } else {
                if (!TerritoryDirectory::isId($id)) {
                    throw new NotFoundHttpException('Jadwal pengajian tidak ditemukan.');
                }
                $schedule = ScopeAccess::requireRecord(JadwalPengajian::findBySql(
                    'SELECT * FROM {{jadwal_pengajian}} WHERE [[id]] = :id FOR UPDATE',
                    [':id' => $id]
                )->one());
                $oldTerritory = self::selectedTerritory($schedule);
                if (!self::canEdit($schedule->tingkat, $schedule->status_kegiatan, $oldTerritory, $role)) {
                    throw new ForbiddenHttpException('Jadwal ini tidak dapat diedit.');
                }
                $owner = TerritoryDirectory::FIELDS[$level];
                if (($schedule->tingkat !== $level || (string) $territory[$owner] !== (string) $oldTerritory[$owner])
                    && PresensiJamaah::find()->where(['jadwal_id' => $id])->exists()) {
                    throw new UserException('Wilayah jadwal tidak dapat diubah setelah presensi tercatat.');
                }
            }

            $schedule->tingkat = $level;
            foreach (TerritoryDirectory::FIELDS as $field) {
                $schedule->$field = $field === TerritoryDirectory::FIELDS[$level] ? $territory[$field] : null;
            }
            $schedule->lokasi_masjid_id = $location;
            foreach (['judul_kegiatan', 'waktu_mulai', 'waktu_selesai', ...self::OPTIONAL_FIELDS] as $field) {
                if (array_key_exists($field, $data)) {
                    if ($data[$field] !== null && !is_scalar($data[$field])) {
                        throw new UserException('Format isian jadwal tidak valid.');
                    }
                    $value = trim((string) $data[$field]);
                    $schedule->$field = $value === '' ? null : $value;
                }
            }
            foreach (['waktu_mulai', 'waktu_selesai'] as $field) {
                $value = str_replace('T', ' ', (string) $schedule->$field);
                $schedule->$field = strlen($value) === 16 ? $value . ':00' : $value;
            }
            foreach (['materi_hadis', 'materi_ceramah'] as $field) {
                if (strlen((string) $schedule->$field) > 65535) {
                    throw new UserException('Isi materi terlalu panjang.');
                }
            }
            if (!$schedule->validate()) {
                throw new UserException(implode(' ', $schedule->getFirstErrors()));
            }
            if ($schedule->waktu_selesai <= $schedule->waktu_mulai) {
                throw new UserException('Waktu selesai harus setelah waktu mulai.');
            }
            if (!$schedule->save(false)) {
                throw new UserException('Jadwal tidak dapat disimpan.');
            }
            JadwalMateriService::synchronize($schedule, $data);
            return $schedule;
        });
    }
}
