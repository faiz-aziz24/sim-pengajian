<?php

namespace common\services;

use common\models\{OperatorRoles, PpgKelas, PpgNilaiPrestasi, PpgProgresIndividu};
use Yii;
use yii\base\UserException;
use yii\db\Query;
use yii\web\{ConflictHttpException, ForbiddenHttpException};

final class PpgMatriksService
{
    private const SOURCES = [
        'progres' => ['ppg_progres_individu', 'ppg_butir_progres', 'butir_id', 'status'],
        'nilai' => ['ppg_nilai_prestasi', 'ppg_indikator_kelas', 'indikator_id', 'nilai'],
    ];
    public const LIMIT = 320;

    public static function choices(string $mode): array
    {
        return $mode === 'nilai' ? PpgNilaiPrestasi::SKALA : PpgProgresIndividu::STATUS;
    }

    public static function rows(PpgKelas $class): Query
    {
        return (new Query())->from(['a' => 'ppg_anggota_kelas'])->innerJoin(['j' => 'jamaah'], 'j.id = a.jamaah_id')
            ->where(['a.kelas_id' => $class->id])->select(['a.id', 'j.nama_lengkap'])->orderBy(['j.nama_lengkap' => SORT_ASC, 'a.id' => SORT_ASC]);
    }

    public static function columns(PpgKelas $class, string $mode, string $filter): Query
    {
        if ($mode === 'nilai') {
            return (new Query())->from('ppg_indikator_kelas')->where(['kelas_id' => $class->id, 'domain_kode' => $filter])
                ->select(['id', 'kode' => 'kode_indikator', 'uraian' => 'indikator', 'metode_penilaian', 'catatan_rubrik'])
                ->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC]);
        }
        return (new Query())->from(['b' => 'ppg_butir_progres'])->innerJoin(['t' => 'ppg_target_kelas'], 't.id = b.target_kelas_id')
            ->where(['b.kelas_id' => $class->id, 't.komponen_kode' => $filter])
            ->select(['b.id', 'kode' => 't.kode_target', 'b.uraian', 'judul' => 't.judul'])->orderBy(['t.kode_target' => SORT_ASC, 'b.id' => SORT_ASC]);
    }

    public static function values($classId, string $mode, array $memberIds, array $itemIds): array
    {
        [$table, , $item, $field] = self::SOURCES[$mode];
        $values = [];
        foreach ((new Query())->from($table)->select(['anggota_id', $item, $field])
            ->where(['kelas_id' => $classId, 'anggota_id' => $memberIds, $item => $itemIds])->all() as $row) {
            $values[$row['anggota_id']][$row[$item]] = (int) $row[$field];
        }
        return $values;
    }

    public static function save(PpgKelas $class, string $mode, $input, ?OperatorRoles $role): int
    {
        if (!is_array($input) || !array_is_list($input) || count($input) > self::LIMIT) {
            throw new UserException('Format matriks tidak valid atau jumlah perubahan melebihi kapasitas satu halaman.');
        }
        $changes = [];
        $choices = self::choices($mode);
        foreach ($input as $cell) {
            if (!is_array($cell) || !TerritoryDirectory::isId($cell['anggota'] ?? null)
                || !TerritoryDirectory::isId($cell['butir'] ?? null) || !array_key_exists('awal', $cell) || !array_key_exists('nilai', $cell)) {
                throw new UserException('Identitas sel matriks tidak valid.');
            }
            $key = $cell['anggota'] . ':' . $cell['butir'];
            foreach (['awal', 'nilai'] as $field) {
                $value = $cell[$field];
                if ($value === null && $mode === 'nilai') {
                    continue;
                }
                if (!is_int($value) || !isset($choices[$value])) {
                    throw new UserException('Pilih status progres atau nilai yang tersedia.');
                }
            }
            if (isset($changes[$key])) {
                throw new UserException('Sel yang sama dikirim lebih dari sekali.');
            }
            $changes[$key] = $cell;
        }

        return Yii::$app->db->transaction(function () use ($class, $mode, $changes, $role) {
            PpgKelasService::requireActive($class->periode_id);
            $class = PpgKelasService::lockClass($class);
            if (!PpgAksesKelas::teaches($class, $role)) {
                throw new ForbiddenHttpException('Matriks hanya dapat diubah oleh pengampu atau pengelola kelas.');
            }
            [$table, $items, $itemField, $valueField] = self::SOURCES[$mode];
            $memberIds = array_unique(array_column($changes, 'anggota'));
            $itemIds = array_unique(array_column($changes, 'butir'));
            $members = (new Query())->from('ppg_anggota_kelas')->where(['kelas_id' => $class->id, 'id' => $memberIds])->count();
            $matchedItems = (new Query())->from($items)->where(['kelas_id' => $class->id, 'id' => $itemIds])->count();
            if ((int) $members !== count($memberIds) || (int) $matchedItems !== count($itemIds)) {
                throw new UserException('Anggota atau butir penilaian sudah berubah atau berada di luar kelas ini. Muat ulang matriks.');
            }
            $stored = self::values($class->id, $mode, $memberIds, $itemIds);
            $writes = [];
            $deletes = ['or'];
            foreach ($changes as ['anggota' => $member, 'butir' => $item, 'awal' => $before, 'nilai' => $value]) {
                $current = $stored[$member][$item] ?? ($mode === 'progres' ? 0 : null);
                if ($value === $current) {
                    continue;
                }
                if ($before !== $current) {
                    throw new ConflictHttpException('Nilai atau progres sudah diubah oleh pengisi lain. Muat ulang matriks sebelum menyimpan lagi.');
                }
                if ($value === null) {
                    $deletes[] = ['anggota_id' => $member, $itemField => $item];
                } else {
                    $writes[] = [$class->id, $member, $item, $value, Yii::$app->user->id, date('Y-m-d H:i:s')];
                }
            }

            $db = Yii::$app->db;
            if (count($deletes) > 1) {
                $db->createCommand()->delete($table, ['and', ['kelas_id' => $class->id], $deletes])->execute();
            }
            if ($writes) {
                $command = $db->createCommand()->batchInsert($table,
                    ['kelas_id', 'anggota_id', $itemField, $valueField, 'dinilai_oleh', 'diperbarui_at'], $writes);
                $db->createCommand($command->getSql() . " ON DUPLICATE KEY UPDATE $valueField = VALUES($valueField),
                    dinilai_oleh = VALUES(dinilai_oleh), diperbarui_at = VALUES(diperbarui_at)", $command->params)->execute();
            }
            return count($writes) + count($deletes) - 1;
        });
    }
}
