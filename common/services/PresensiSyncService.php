<?php

namespace common\services;

use common\models\{JadwalPengajian, PresensiJamaah};
use Yii;
use yii\base\UserException;
use yii\db\{ActiveQuery, IntegrityException};
use yii\web\{ForbiddenHttpException, HttpException, NotFoundHttpException};

/** Both entry points record one attendance per schedule and jamaah. */
class PresensiSyncService
{
    public static function participantQuery(JadwalPengajian $schedule): ActiveQuery
    {
        $field = TerritoryDirectory::FIELDS[$schedule->tingkat] ?? null;
        if ($field === null) {
            throw new UserException('Tingkat wilayah agenda tidak dikenali.');
        }
        $owner = $schedule->$field;
        if ($owner === null) {
            // Older schedules could store only the mosque and the attendance level.
            $location = $schedule->lokasiMasjid;
            $owner = match ($schedule->tingkat) {
                'DAERAH' => $location?->desa?->daerah_id,
                'DESA' => $location?->desa_id,
                'KELOMPOK' => $location?->id,
            };
        }
        if (!TerritoryDirectory::isId($owner)) {
            throw new UserException('Wilayah agenda belum lengkap.');
        }
        return TerritoryDirectory::jamaah($schedule->tingkat, [$field => $owner])
            ->andWhere(['jamaah.is_active' => 1]);
    }

    public static function record($jadwalId, $qrToken, $status = 'HADIR', $offlineEventId = null): array
    {
        ScopeAccess::requireRole('PRESENSI');
        if (!is_string($qrToken)) {
            throw new UserException('Token QR tidak valid.');
        }
        if ($status !== 'HADIR') {
            throw new UserException('Scan QR hanya untuk status Hadir. Pilih status lain melalui Presensi Manual.');
        }
        return self::recordParticipant($jadwalId, QrCardService::jamaahId(trim($qrToken)), 'HADIR', $offlineEventId === '' ? null : $offlineEventId);
    }

    public static function recordManual($jadwalId, $jamaahId, $status = 'HADIR'): array
    {
        ScopeAccess::requireRole('PRESENSI');
        return self::recordParticipant($jadwalId, $jamaahId, $status, null);
    }

    private static function recordParticipant($jadwalId, $jamaahId, $status, $offlineEventId): array
    {
        if (!TerritoryDirectory::isId($jadwalId)) {
            throw new NotFoundHttpException('Jadwal pengajian tidak ditemukan.');
        }
        if (!TerritoryDirectory::isId($jamaahId)) {
            throw new UserException('Pilih jamaah dari daftar.');
        }
        if (!is_string($status) || !isset(PresensiJamaah::STATUS_LABELS[$status])) {
            throw new UserException('Status presensi tidak dikenal.');
        }
        if ($offlineEventId !== null && (!is_string($offlineEventId) || !preg_match('/^[a-zA-Z0-9_-]{8,64}$/D', $offlineEventId))) {
            throw new UserException('ID offline tidak valid.');
        }

        $key = ['jadwal_id' => $jadwalId, 'jamaah_id' => $jamaahId];
        try {
            return Yii::$app->db->transaction(function () use ($key, $jadwalId, $jamaahId, $status, $offlineEventId) {
                $schedule = ScopeAccess::requireRecord(JadwalPengajian::findBySql(
                    'SELECT * FROM {{jadwal_pengajian}} WHERE id = :id FOR UPDATE', [':id' => $jadwalId]
                )->one());
                if ($schedule->status_kegiatan === 'CANCELLED') {
                    throw new UserException('Jadwal dibatalkan.');
                }

                $participant = self::participantQuery($schedule)->select('jamaah.id')->andWhere(['jamaah.id' => $jamaahId])
                    ->createCommand();
                if (!Yii::$app->db->createCommand($participant->getSql() . ' LOCK IN SHARE MODE', $participant->params)->queryScalar()) {
                    throw new ForbiddenHttpException('Jamaah tidak aktif atau di luar lingkup presensi agenda ini.');
                }

                $existing = PresensiJamaah::findOne($key);
                if ($existing) {
                    return ['status' => 'already-recorded', 'id' => $existing->id];
                }
                if ($offlineEventId !== null && PresensiJamaah::findOne(['offline_event_id' => $offlineEventId])) {
                    throw new UserException('ID antrean sudah dipakai untuk presensi lain.');
                }

                $entry = new PresensiJamaah($key + [
                    'status_kehadiran' => $status,
                    'waktu_presensi' => $status === 'HADIR' ? date('Y-m-d H:i:s') : null,
                    'is_offline_sync' => $offlineEventId === null ? 0 : 1,
                    'offline_event_id' => $offlineEventId,
                ]);
                if (!$entry->save()) {
                    throw new UserException(implode(' ', $entry->getFirstErrors()));
                }
                return ['status' => 'created', 'id' => $entry->id];
            });
        } catch (IntegrityException $error) {
            if ($offlineEventId !== null && PresensiJamaah::findOne(['offline_event_id' => $offlineEventId])) {
                throw new UserException('ID antrean sudah dipakai untuk presensi lain.');
            }
            throw $error;
        }
    }

    public static function batch(array $events): array
    {
        if (count($events) > 100) {
            throw new UserException('Maksimum 100 event per sinkronisasi.');
        }
        $results = [];
        foreach ($events as $index => $event) {
            try {
                if (!is_array($event)) {
                    throw new UserException('Format data presensi tidak valid.');
                }
                $results[] = ['index' => $index] + self::record(
                    $event['jadwal_id'] ?? null, $event['qr_token'] ?? '', $event['status'] ?? 'HADIR', $event['event_id'] ?? null
                );
            } catch (\Throwable $error) {
                $results[] = ['index' => $index, 'status' => 'error',
                    'message' => $error instanceof UserException || $error instanceof HttpException
                        ? $error->getMessage() : 'Data presensi tidak valid.'];
            }
        }
        return $results;
    }
}
