<?php

namespace common\services;

use common\models\{JadwalPengajian, Kelompok, OperatorRoles, PresensiJamaah};
use Yii;
use yii\base\UserException;
use yii\db\Transaction;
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
            $owner = $schedule->$field ?? match ($schedule->tingkat) {
                'DAERAH' => $schedule->lokasiMasjid?->desa?->daerah_id,
                'DESA' => $schedule->lokasiMasjid?->desa_id,
                'KELOMPOK' => $schedule->lokasi_masjid_id,
            };
            return TerritoryDirectory::resolve($schedule->tingkat, [$field => $owner]);
        } catch (UserException $exception) {
            return array_fill_keys(TerritoryDirectory::FIELDS, null);
        }
    }

    public static function canEdit(string $level, ?string $status, array $territory, OperatorRoles $role): bool
    {
        $field = TerritoryDirectory::FIELDS[$level] ?? null;
        if (!in_array($status, ['PLANNED', 'ONGOING'], true) || $field === null || !isset($territory[$field])) {
            return false;
        }
        if ($role->scope_level === 'GLOBAL') {
            return true;
        }
        return $level === $role->scope_level && (string) $territory[$field] === (string) $role->$field;
    }

    public static function resolveScope(array $data, OperatorRoles $role): array
    {
        $level = $data['tingkat'] ?? $role->scope_level;
        if (!is_string($level) || !isset(TerritoryDirectory::FIELDS[$level])) {
            throw new UserException('Pilih tingkat pengajian.');
        }
        if ($role->scope_level !== 'GLOBAL') {
            if ($level !== $role->scope_level) {
                throw new ForbiddenHttpException('Agenda harus dibuat pada tingkat penugasan operator.');
            }
            $field = TerritoryDirectory::FIELDS[$level];
            $territory = TerritoryDirectory::resolve($level, [$field=>$role->$field]);
            foreach ($territory as $key=>$value) {
                if (isset($data[$key]) && $data[$key] !== '' && (!TerritoryDirectory::isId($data[$key])
                    || (string)$data[$key] !== (string)$value)) {
                    throw new ForbiddenHttpException('Wilayah agenda mengikuti penugasan operator.');
                }
            }
            return $territory;
        }
        $territory = TerritoryDirectory::resolve($level, $data);
        ScopeAccess::requireTerritory($territory['kelompok_id'], $territory['desa_id'], $territory['daerah_id']);
        return $territory;
    }

    public static function applyPeriod(JadwalPengajian $schedule, array $data): void
    {
        foreach (['waktu_mulai', 'waktu_selesai'] as $field) {
            $value = $data[$field] ?? $schedule->$field;
            if (!is_string($value)) {
                throw new UserException('Isi waktu mulai dan selesai pengajian.');
            }
            $value = str_replace('T', ' ', trim($value));
            $schedule->$field = strlen($value) === 16 ? $value . ':00' : $value;
        }
        if (!$schedule->validate(['waktu_mulai', 'waktu_selesai'])) {
            throw new UserException(implode(' ', $schedule->getFirstErrors()));
        }
        if ($schedule->waktu_selesai <= $schedule->waktu_mulai) {
            throw new UserException('Waktu selesai harus setelah waktu mulai.');
        }
    }

    public static function save($id, array $data): JadwalPengajian
    {
        $role = PresensiAgendaAccess::role();
        $territory = self::resolveScope($data, $role);
        $level = $data['tingkat'] ?? $role->scope_level;
        $defaultLocation = $role->scope_level === 'KELOMPOK' ? $role->kelompok_id : null;
        $location = $data['lokasi_masjid_id'] ?? $defaultLocation;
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

        $type = $data['jenis_agenda'] ?? null;
        if ($type !== null && (!is_string($type) || !isset(JadwalPengajian::AGENDA_TYPES[$type]))) {
            throw new UserException('Pilih jenis agenda.');
        }
        return Yii::$app->db->transaction(function () use ($id, $data, $role, $level, $territory, $location, $type) {
            $sameTerritory = false;
            if ($id === null) {
                $type ??= array_key_first(PresensiAgendaAccess::types()) ?? 'UMUM';
                PresensiAgendaAccess::requireType($type);
                $schedule = new JadwalPengajian([
                    'created_by_jamaah_id' => Yii::$app->user->id,
                    'status_kegiatan' => 'PLANNED',
                    'jenis_agenda' => $type,
                ]);
            } else {
                if (!TerritoryDirectory::isId($id)) {
                    throw new NotFoundHttpException('Jadwal pengajian tidak ditemukan.');
                }
                $schedule = ScopeAccess::requireRecord(JadwalPengajian::findBySql(
                    'SELECT * FROM {{jadwal_pengajian}} WHERE [[id]] = :id FOR UPDATE',
                    [':id' => $id]
                )->one());
                PresensiAgendaAccess::requireType($schedule->jenis_agenda);
                if ($type !== null && $type !== $schedule->jenis_agenda) {
                    throw new UserException('Jenis agenda ditetapkan saat jadwal dibuat.');
                }
                $oldTerritory = self::selectedTerritory($schedule);
                if (!self::canEdit($schedule->tingkat, $schedule->status_kegiatan, $oldTerritory, $role)) {
                    throw new ForbiddenHttpException('Jadwal ini tidak dapat diedit.');
                }
                $owner = TerritoryDirectory::FIELDS[$level];
                $sameTerritory = $schedule->tingkat === $level && (string) $territory[$owner] === (string) $oldTerritory[$owner];
                if (!$sameTerritory && PresensiJamaah::find()->where(['jadwal_id' => $id])->exists()) {
                    throw new UserException('Wilayah jadwal tidak dapat diubah setelah presensi tercatat.');
                }
            }

            $schedule->tingkat = $level;
            foreach (TerritoryDirectory::FIELDS as $field) {
                $schedule->$field = $field === TerritoryDirectory::FIELDS[$level] ? $territory[$field] : null;
            }
            $schedule->lokasi_masjid_id = $location;
            foreach (['judul_kegiatan', ...self::OPTIONAL_FIELDS] as $field) {
                if (array_key_exists($field, $data)) {
                    if ($data[$field] !== null && !is_scalar($data[$field])) {
                        throw new UserException('Format isian jadwal tidak valid.');
                    }
                    $value = trim((string) $data[$field]);
                    $schedule->$field = $value === '' ? null : $value;
                }
            }
            self::applyPeriod($schedule, $data);
            foreach (['materi_hadis', 'materi_ceramah'] as $field) {
                if (strlen((string) $schedule->$field) > 65535) {
                    throw new UserException('Isi materi terlalu panjang.');
                }
            }
            if (!$schedule->validate()) {
                throw new UserException(implode(' ', $schedule->getFirstErrors()));
            }
            $existing = $schedule->isNewRecord ? [] : $schedule->getMateri()->indexBy('id')->all();
            $submitted = JadwalMateriService::submitted($existing, $data);
            $sameBooking = $sameTerritory && !$schedule->getDirtyAttributes(['waktu_mulai', 'waktu_selesai']);
            $materials = $submitted ?? array_map(static fn ($row) => $row->getAttributes(JadwalMateriService::FIELDS), $existing);
            JadwalPemateriService::validateAssignments($schedule, $territory, $materials, $sameBooking ? $existing : []);
            if (!$schedule->save(false)) {
                throw new UserException('Jadwal tidak dapat disimpan.');
            }
            JadwalMateriService::synchronize($schedule, $submitted, $existing);
            if ($schedule->jenis_agenda === 'GENERUS') {
                PresensiGenerusService::save($schedule, $territory, PresensiGenerusService::input($data), $sameTerritory);
            }
            return $schedule;
        }, Transaction::READ_COMMITTED);
    }
}
