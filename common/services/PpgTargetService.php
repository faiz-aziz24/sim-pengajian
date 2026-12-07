<?php

namespace common\services;

use common\models\{OperatorRoles, PpgKurikulum, PpgTarget};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, Query};
use yii\web\NotFoundHttpException;

final class PpgTargetService
{
    public const RINCIAN = ['JUZ' => 'Juz', 'SURAT' => 'Surat', 'RINCIAN' => 'Rincian teks'];

    public static function context(OperatorRoles $role): array
    {
        return match ($role->scope_level) {
            'KELOMPOK' => ['level' => 'KELOMPOK', 'daerah' => $role->kelompok->desa->daerah_id, 'kelompok' => $role->kelompok_id],
            'DESA' => ['level' => 'DAERAH', 'daerah' => $role->desa->daerah_id, 'kelompok' => null],
            'DAERAH' => ['level' => 'DAERAH', 'daerah' => $role->daerah_id, 'kelompok' => null],
            default => ['level' => 'ACUAN', 'daerah' => null, 'kelompok' => null],
        };
    }

    public static function canWrite(OperatorRoles $role): bool
    {
        return in_array($role->scope_level, ['GLOBAL', 'DAERAH', 'KELOMPOK'], true);
    }

    public static function owns(PpgTarget $target, array $context): bool
    {
        if ($target->cakupan !== $context['level']) {
            return false;
        }

        return match ($target->cakupan) {
            'DAERAH' => (string) $target->daerah_id === (string) $context['daerah'],
            'KELOMPOK' => (string) $target->kelompok_id === (string) $context['kelompok'],
            default => true,
        };
    }

    private static function visibleScope(array $context): array
    {
        $scope = ['or', ['cakupan' => 'ACUAN']];
        if ($context['daerah'] !== null) {
            $scope[] = ['cakupan' => 'DAERAH', 'daerah_id' => $context['daerah']];
        }
        if ($context['kelompok'] !== null) {
            $scope[] = ['cakupan' => 'KELOMPOK', 'kelompok_id' => $context['kelompok']];
        }
        return $scope;
    }

    public static function visibleTarget($id, array $context): PpgTarget
    {
        $target = TerritoryDirectory::isId($id)
            ? PpgTarget::find()->where(['id' => $id])->andWhere(self::visibleScope($context))->one()
            : null;
        if (!$target) {
            throw new NotFoundHttpException('Target PPG tidak ditemukan.');
        }
        return $target;
    }

    public static function effectiveTargets(array $context, array $criteria): Query
    {
        $levels = (new Query())->from(PpgTarget::tableName())->select([
            '*', 'prioritas' => new Expression("ROW_NUMBER() OVER (PARTITION BY kurikulum_id, jenjang_kode, semester, kode_target
                ORDER BY CASE cakupan WHEN 'KELOMPOK' THEN 1 WHEN 'DAERAH' THEN 2 ELSE 3 END)"),
        ])->where(self::visibleScope($context))->andWhere($criteria);
        return (new Query())->from(['t' => $levels])->where(['t.prioritas' => 1]);
    }

    public static function setOwner(PpgTarget $target, array $context): void
    {
        $target->cakupan = $context['level'];
        $target->daerah_id = $context['level'] === 'DAERAH' ? $context['daerah'] : null;
        $target->kelompok_id = $context['level'] === 'KELOMPOK' ? $context['kelompok'] : null;
    }

    public static function requireSemester($version, string $level, $semester): void
    {
        if (!(new Query())->from('mst_ppg_jenjang_semester')
            ->where(['kurikulum_id' => $version, 'jenjang_kode' => $level, 'semester' => $semester])->exists()) {
            throw new UserException('Jenjang dan semester belum terdaftar pada versi kurikulum ini.');
        }
    }

    public static function requireEditableVersion($id): void
    {
        $version = PpgKurikulum::findBySql('SELECT * FROM {{mst_ppg_kurikulum}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
        if (!$version || $version->status === 'ARSIP') {
            throw new UserException('Pilih versi kurikulum yang masih dapat diedit.');
        }
    }

    public static function details($id): array
    {
        return (new Query())->select(['jenis', 'nomor_mulai', 'nomor_sampai', 'keterangan'])->from('mst_target_rincian_materi')
            ->where(['target_id' => $id])->orderBy(['urutan' => SORT_ASC])->all();
    }

    public static function detailInput($submitted): array
    {
        if (!is_array($submitted) || count($submitted) > 60) {
            throw new UserException('Gunakan maksimal 60 rincian per target.');
        }
        $details = [];
        foreach ($submitted as $row) {
            if (!is_array($row)) {
                throw new UserException('Format rincian target tidak valid.');
            }
            $detail = [];
            foreach (['jenis', 'nomor_mulai', 'nomor_sampai', 'keterangan'] as $field) {
                $value = $row[$field] ?? '';
                if (!is_scalar($value)) {
                    throw new UserException('Format rincian target tidak valid.');
                }
                $detail[$field] = trim((string) $value);
            }
            $details[] = $detail;
        }
        return $details;
    }

    public static function normalizeDetails(array $input): array
    {
        $rows = [];
        foreach ($input as ['jenis' => $type, 'nomor_mulai' => $start, 'nomor_sampai' => $end, 'keterangan' => $text]) {
            if ($start === '' && $end === '' && $text === '') {
                continue;
            }
            if (!isset(self::RINCIAN[$type]) || mb_strlen($text) > 250) {
                throw new UserException('Jenis rincian tidak valid atau keterangan lebih dari 250 karakter.');
            }
            if ($type === 'RINCIAN') {
                if ($text === '' || $start !== '' || $end !== '') {
                    throw new UserException('Rincian teks hanya memerlukan keterangan.');
                }
            } else {
                $limit = $type === 'JUZ' ? 30 : 114;
                if (!ctype_digit($start) || !ctype_digit($end) || (int) $start < 1 || (int) $end < (int) $start || (int) $end > $limit) {
                    throw new UserException("Periksa batas rincian. Pilih nomor 1–$limit dan pastikan akhir tidak lebih kecil dari awal.");
                }
            }
            $rows[] = [$type, $start === '' ? null : (int) $start, $end === '' ? null : (int) $end, $text === '' ? null : $text];
        }
        return $rows;
    }

    public static function saveTarget(PpgTarget $target, array $rows, array $context): void
    {
        Yii::$app->db->transaction(function () use ($target, $rows, $context) {
            self::requireEditableVersion($target->kurikulum_id);
            self::requireSemester($target->kurikulum_id, $target->jenjang_kode, $target->semester);
            if (!$target->isNewRecord) {
                self::lockOwned($target->id, $context);
            }
            if (!$target->save(false)) {
                throw new UserException('Target tidak dapat disimpan.');
            }
            Yii::$app->db->createCommand()->delete('mst_target_rincian_materi', ['target_id' => $target->id])->execute();
            if ($rows) {
                $values = [];
                foreach ($rows as $index => $row) {
                    $values[] = [$target->id, $index + 1, ...$row];
                }
                Yii::$app->db->createCommand()->batchInsert('mst_target_rincian_materi',
                    ['target_id', 'urutan', 'jenis', 'nomor_mulai', 'nomor_sampai', 'keterangan'], $values)->execute();
            }
        });
    }

    public static function deleteTarget(PpgTarget $target, array $context): void
    {
        Yii::$app->db->transaction(function () use ($target, $context) {
            self::requireEditableVersion($target->kurikulum_id);
            if (!self::lockOwned($target->id, $context)->delete()) {
                throw new UserException('Target tidak dapat dihapus.');
            }
        });
    }

    private static function lockOwned($id, array $context): PpgTarget
    {
        $target = PpgTarget::findBySql('SELECT * FROM {{mst_target_materi}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
        if (!$target || !self::owns($target, $context)) {
            throw new NotFoundHttpException('Target PPG tidak ditemukan.');
        }
        return $target;
    }
}
