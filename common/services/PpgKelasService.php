<?php

namespace common\services;

use common\models\{Jamaah, OperatorRoles, PpgAnggotaKelas, PpgJurnalKbm, PpgKelas, PpgKurikulum, PpgPeriode};
use Yii;
use yii\base\UserException;
use yii\db\Query;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

final class PpgKelasService
{
    public const PROGRES_KOMPONEN = [
        'HAFALAN' => 'Hafalan', 'BACAAN' => 'Bacaan', 'MAKNA_QURAN' => 'Makna Al-Qur’an', 'MAKNA_HADITS' => 'Makna Hadits',
    ];

    public static function requireActive($id): PpgPeriode
    {
        // Class operations can proceed in parallel while period activation takes an exclusive lock.
        $period = PpgPeriode::findBySql('SELECT * FROM {{ppg_periode}} WHERE id = :id LOCK IN SHARE MODE', [':id' => $id])->one();
        if (!$period) {
            throw new NotFoundHttpException('Periode PPG tidak ditemukan.');
        }
        if (!$period->is_active) {
            throw new UserException('Penulisan data hanya tersedia pada periode aktif.');
        }
        return $period;
    }

    public static function lockPeriod($id): PpgPeriode
    {
        $period = PpgPeriode::findBySql('SELECT * FROM {{ppg_periode}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
        return $period ?? throw new NotFoundHttpException('Periode PPG tidak ditemukan.');
    }

    public static function lockPublished($id): PpgKurikulum
    {
        $version = PpgKurikulum::findBySql('SELECT * FROM {{mst_ppg_kurikulum}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
        if (!$version || $version->status !== 'TERBIT') {
            throw new UserException('Gunakan versi kurikulum PPG yang sudah terbit.');
        }
        return $version;
    }

    public static function lockClass(PpgKelas $class): PpgKelas
    {
        $locked = PpgKelas::findBySql('SELECT * FROM {{ppg_kelas}} WHERE id = :id FOR UPDATE', [':id' => $class->id])->one();
        return $locked ?? throw new NotFoundHttpException('Kelas PPG tidak ditemukan.');
    }

    public static function saveClass(PpgKelas $model, ?OperatorRoles $role): void
    {
        Yii::$app->db->transaction(function () use ($model, $role) {
            $period = self::requireActive($model->periode_id);
            $created = $model->isNewRecord;
            $current = $created ? $model : self::lockClass($model);
            if (!PpgAksesKelas::manages($current->kelompok_id, $role)) {
                throw new ForbiddenHttpException('Kelas hanya dapat dikelola dalam cakupan kelompok.');
            }
            if ($created) {
                self::lockPublished($period->kurikulum_id);
                PpgTargetService::requireSemester($period->kurikulum_id, $model->jenjang_kode, $period->semester);
            }
            $ids = array_unique(array_filter([$model->wali_id, $model->muballigh_id]));
            sort($ids, SORT_REGULAR);
            foreach ($ids as $id) {
                $person = Jamaah::findForUpdate($id);
                if (!$person || !$person->is_active || $person->status_jamaah !== 'AKTIF'
                    || (string) $person->kelompok_id !== (string) $current->kelompok_id) {
                    throw new UserException('Wali kelas dan muballigh harus jamaah aktif dari kelompok kelas ini.');
                }
            }
            if (!$model->save(false)) {
                throw new UserException('Kelas tidak dapat disimpan.');
            }
            if ($created) {
                self::snapshot($model, $period);
            }
        });
    }

    public static function refresh(PpgKelas $class, ?OperatorRoles $role): void
    {
        Yii::$app->db->transaction(function () use ($class, $role) {
            $period = self::requireActive($class->periode_id);
            $class = self::lockClass($class);
            if (!PpgAksesKelas::manages($class->kelompok_id, $role)) {
                throw new ForbiddenHttpException('Acuan kelas hanya dapat dikelola dalam cakupan kelompok.');
            }
            if (self::hasActivities($class->id)) {
                throw new UserException('Acuan kelas sudah digunakan pada jurnal, progres, atau nilai.');
            }
            self::lockPublished($period->kurikulum_id);
            foreach (['ppg_butir_progres', 'ppg_target_kelas', 'ppg_indikator_kelas'] as $table) {
                Yii::$app->db->createCommand()->delete($table, ['kelas_id' => $class->id])->execute();
            }
            self::snapshot($class, $period);
        });
    }

    public static function hasActivities($id): bool
    {
        foreach (['ppg_jurnal_kbm', 'ppg_progres_individu', 'ppg_nilai_prestasi'] as $table) {
            if ((new Query())->from($table)->where(['kelas_id' => $id])->exists()) {
                return true;
            }
        }
        return false;
    }

    private static function snapshot(PpgKelas $class, PpgPeriode $period): void
    {
        $context = ['daerah' => $class->kelompok->desa->daerah_id, 'kelompok' => $class->kelompok_id];
        $targets = PpgTargetService::effectiveTargets($context, [
            'kurikulum_id' => $period->kurikulum_id, 'jenjang_kode' => $class->jenjang_kode, 'semester' => $period->semester,
        ])->innerJoin(['m' => 'mst_ppg_materi'], 'm.kode=t.materi_kode')->andWhere(['t.is_active' => 1])
            ->select(['t.id', 't.kode_target', 'm.komponen_kode', 't.judul', 't.target_capaian', 't.strategi_penyampaian'])->all();
        $details = (new Query())->from('mst_target_rincian_materi')->where(['target_id' => array_column($targets, 'id')])
            ->orderBy(['urutan' => SORT_ASC])->all();
        $byTarget = [];
        foreach ($details as $detail) {
            $byTarget[$detail['target_id']][] = $detail;
        }
        $db = Yii::$app->db;
        $items = [];
        foreach ($targets as $target) {
            $sourceId = $target['id'];
            unset($target['id']);
            $db->createCommand()->insert('ppg_target_kelas', $target + ['kelas_id' => $class->id])->execute();
            if (!isset(self::PROGRES_KOMPONEN[$target['komponen_kode']])) {
                continue;
            }
            $targetId = $db->getLastInsertID();
            foreach ($byTarget[$sourceId] ?? [null] as $detail) {
                $items[] = [$class->id, $targetId, self::detailLabel($detail, $target['judul'])];
            }
        }
        if ($items) {
            $db->createCommand()->batchInsert('ppg_butir_progres', ['kelas_id', 'target_kelas_id', 'uraian'], $items)->execute();
        }
        $db->createCommand('INSERT INTO {{ppg_indikator_kelas}}
            (kelas_id, kode_indikator, domain_kode, urutan, indikator, metode_penilaian, catatan_rubrik)
            SELECT :kelas, kode_indikator, domain_kode, urutan, indikator, metode_penilaian, catatan_rubrik
            FROM {{mst_indikator_prestasi}} WHERE kurikulum_id = :versi AND jenjang_kode = :jenjang AND semester = :semester', [
            ':kelas' => $class->id, ':versi' => $period->kurikulum_id, ':jenjang' => $class->jenjang_kode, ':semester' => $period->semester,
        ])->execute();
    }

    private static function detailLabel(?array $detail, string $fallback): string
    {
        if (!$detail) {
            return $fallback;
        }
        if ($detail['jenis'] === 'RINCIAN') {
            return $detail['keterangan'];
        }
        $range = $detail['nomor_mulai'] . ($detail['nomor_mulai'] === $detail['nomor_sampai'] ? '' : '–' . $detail['nomor_sampai']);
        $label = ucfirst(strtolower($detail['jenis'])) . ' ' . $range;
        return $detail['keterangan'] ? $label . ' · ' . $detail['keterangan'] : $label;
    }

    public static function eligible(array $conditions = []): \yii\db\ActiveQuery
    {
        return Jamaah::find()->where($conditions)->andWhere(['jamaah.status_pernikahan' => 'BELUM_MENIKAH',
            'jamaah.status_jamaah' => 'AKTIF', 'jamaah.is_active' => 1]);
    }

    public static function addMembers(PpgKelas $class, array $ids, ?OperatorRoles $role): void
    {
        Yii::$app->db->transaction(function () use ($class, $ids, $role) {
            self::requireActive($class->periode_id);
            $class = self::lockClass($class);
            self::requireManage($class, $role);
            sort($ids, SORT_REGULAR);
            foreach ($ids as $id) {
                $person = Jamaah::findForUpdate($id);
                if (!$person || !$person->is_active || $person->status_jamaah !== 'AKTIF' || $person->status_pernikahan !== 'BELUM_MENIKAH'
                    || (string) $person->kelompok_id !== (string) $class->kelompok_id) {
                    throw new UserException('Pilih jamaah aktif berstatus Belum Menikah dari kelompok kelas ini.');
                }
            }
            $existing = PpgAnggotaKelas::find()->where(['periode_id' => $class->periode_id, 'jamaah_id' => $ids])->indexBy('jamaah_id')->all();
            foreach ($ids as $id) {
                if (isset($existing[$id])) {
                    if ((string) $existing[$id]->kelas_id !== (string) $class->id) {
                        throw new UserException('Salah satu jamaah sudah terdaftar di kelas lain pada semester ini.');
                    }
                    continue;
                }
                $member = new PpgAnggotaKelas(['kelas_id' => $class->id, 'periode_id' => $class->periode_id, 'jamaah_id' => $id]);
                if (!$member->insert(false)) {
                    throw new UserException('Anggota kelas tidak dapat disimpan.');
                }
            }
        });
    }

    public static function removeMember(PpgKelas $class, $memberId, ?OperatorRoles $role): void
    {
        Yii::$app->db->transaction(function () use ($class, $memberId, $role) {
            self::requireActive($class->periode_id);
            $class = self::lockClass($class);
            self::requireManage($class, $role);
            $member = PpgAnggotaKelas::findOne(['id' => $memberId, 'kelas_id' => $class->id]);
            if (!$member) {
                throw new NotFoundHttpException('Anggota kelas tidak ditemukan.');
            }
            foreach (['ppg_progres_individu', 'ppg_nilai_prestasi', 'ppg_catatan_rapor'] as $table) {
                if ((new Query())->from($table)->where(['kelas_id' => $class->id, 'anggota_id' => $memberId])->exists()) {
                    throw new UserException('Anggota ini sudah mempunyai catatan progres, nilai, atau rapor.');
                }
            }
            if (!$member->delete()) {
                throw new UserException('Anggota kelas tidak dapat dikeluarkan.');
            }
        });
    }

    private static function requireManage(PpgKelas $class, ?OperatorRoles $role): void
    {
        if (!PpgAksesKelas::manages($class->kelompok_id, $role)) {
            throw new ForbiddenHttpException('Plotting hanya dapat dikelola dalam cakupan kelompok.');
        }
    }

    public static function saveJournal(PpgKelas $class, PpgJurnalKbm $journal, ?OperatorRoles $role): void
    {
        Yii::$app->db->transaction(function () use ($class, $journal, $role) {
            $period = self::requireActive($class->periode_id);
            if (!PpgAksesKelas::teaches(self::lockClass($class), $role)) {
                throw new ForbiddenHttpException('Jurnal hanya dapat dicatat oleh pengampu atau pengelola kelas.');
            }
            if ($journal->mulai < $period->mulai || $journal->selesai > $period->selesai) {
                throw new UserException('Tanggal jurnal harus berada dalam rentang periode kelas.');
            }
            $days = (new \DateTimeImmutable($journal->mulai))->diff(new \DateTimeImmutable($journal->selesai))->days;
            if (($journal->frekuensi === 'HARIAN' && $days !== 0) || $days > 6) {
                throw new UserException('Jurnal harian memakai satu tanggal dan jurnal mingguan mencakup maksimal tujuh hari.');
            }
            if (($journal->target_kelas_id === null) === ($journal->kegiatan === null)) {
                throw new UserException('Pilih satu target semester atau satu kegiatan suplementer.');
            }
            if ($journal->target_kelas_id !== null && !(new Query())->from('ppg_target_kelas')
                ->where(['id' => $journal->target_kelas_id, 'kelas_id' => $class->id])->exists()) {
                throw new UserException('Target semester tidak termasuk acuan kelas ini.');
            }
            $journal->kelas_id = $class->id;
            if ($journal->isNewRecord) {
                $journal->dicatat_oleh = Yii::$app->user->id;
            }
            if (!$journal->save(false)) {
                throw new UserException('Jurnal tidak dapat disimpan.');
            }
        });
    }
}
