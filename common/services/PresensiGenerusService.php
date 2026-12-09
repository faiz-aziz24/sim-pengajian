<?php

namespace common\services;

use common\models\{JadwalPengajian, PresensiJamaah};
use Yii;
use yii\base\UserException;
use yii\db\{ActiveQuery, Expression, Query};

final class PresensiGenerusService
{
    public const TABLE = 'peserta_pengajian_generus';

    public static function candidates(string $level, array $territory): ActiveQuery
    {
        return TerritoryDirectory::jamaah($level, $territory)
            ->innerJoin(['a'=>'ppg_anggota_kelas'], 'a.jamaah_id = jamaah.id')
            ->innerJoin(['c'=>'ppg_kelas'], 'c.id = a.kelas_id AND c.periode_id = a.periode_id AND c.kelompok_id = jamaah.kelompok_id')
            ->innerJoin(['p'=>'ppg_periode'], 'p.id = c.periode_id')
            ->innerJoin(['j'=>'mst_ppg_jenjang'], 'j.kode = c.jenjang_kode')
            ->andWhere(['p.is_active'=>1, 'jamaah.is_active'=>1, 'jamaah.status_jamaah'=>'AKTIF',
                'jamaah.status_pernikahan'=>'BELUM_MENIKAH']);
    }

    public static function label(): Expression
    {
        return new Expression("CONCAT_WS(' · ', jamaah.nama_lengkap, j.nama, k.nama_kelompok)");
    }

    public static function selected($scheduleId): array
    {
        return (new Query())->from(['r'=>self::TABLE])->innerJoin(['j'=>'jamaah'], 'j.id = r.jamaah_id')
            ->innerJoin(['k'=>'kelompok'], 'k.id = j.kelompok_id')->where(['r.jadwal_id'=>$scheduleId])
            ->select(['id'=>'j.id','text'=>new Expression("CONCAT_WS(' · ', j.nama_lengkap, r.jenjang_nama, k.nama_kelompok)")])
            ->orderBy(['j.nama_lengkap'=>SORT_ASC,'j.id'=>SORT_ASC])->all();
    }

    public static function input(array $input): ?array
    {
        $json = $input['peserta_generus_json'] ?? '';
        if (!is_string($json)) {
            throw new UserException('Daftar peserta Generus tidak valid.');
        }
        $ids = $json === '' ? ($input['peserta_generus'] ?? null) : json_decode($json, true);
        if ($ids === null && $json === '') {
            return null;
        }
        if (!is_array($ids) || !array_is_list($ids)) {
            throw new UserException('Daftar peserta Generus tidak valid.');
        }
        foreach ($ids as $id) {
            if (!TerritoryDirectory::isId($id)) {
                throw new UserException('Identitas peserta Generus tidak valid.');
            }
        }
        return array_values(array_unique(array_map('strval', $ids)));
    }

    /** The existing schedule row is locked by the caller until the roster is saved. */
    public static function save(JadwalPengajian $schedule, array $territory, ?array $ids, bool $sameTerritory): void
    {
        $current = array_map('strval', (new Query())->from(self::TABLE)->select('jamaah_id')
            ->where(['jadwal_id'=>$schedule->id])->column());
        $ids ??= $current;
        if (!$ids) {
            throw new UserException('Pilih minimal satu Generus yang terdaftar pada kelas PPG aktif.');
        }
        $added = $sameTerritory ? array_values(array_diff($ids, $current)) : $ids;
        $removed = $sameTerritory ? array_values(array_diff($current, $ids)) : $current;
        if ($removed && PresensiJamaah::find()->where(['jadwal_id'=>$schedule->id, 'jamaah_id'=>$removed])->exists()) {
            throw new UserException('Peserta yang presensinya sudah tercatat harus tetap ada pada agenda.');
        }

        $rows = [];
        if ($added) {
            $query = self::candidates($schedule->tingkat, $territory)->andWhere(['jamaah.id'=>$added])
                ->select(['jamaah_id'=>'jamaah.id','kelas_ppg_id'=>'c.id','periode_ppg_id'=>'p.id','jenjang_nama'=>'j.nama']);
            $command = $query->createCommand();
            $rows = Yii::$app->db->createCommand($command->getSql() . ' LOCK IN SHARE MODE', $command->params)->queryAll();
            if (count($rows) !== count($added)) {
                throw new UserException('Peserta baru harus berasal dari wilayah agenda dan masuk kelas PPG periode aktif.');
            }
        }
        if ($removed) {
            Yii::$app->db->createCommand()->delete(self::TABLE, ['jadwal_id'=>$schedule->id,'jamaah_id'=>$removed])->execute();
        }
        foreach (array_chunk($rows, 500) as $batch) {
            Yii::$app->db->createCommand()->batchInsert(self::TABLE,
                ['jadwal_id','jamaah_id','kelas_ppg_id','periode_ppg_id','jenjang_nama'],
                array_map(static fn ($row) => [
                    $schedule->id, $row['jamaah_id'], $row['kelas_ppg_id'], $row['periode_ppg_id'], $row['jenjang_nama'],
                ], $batch))->execute();
        }
    }
}
