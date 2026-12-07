<?php

namespace common\models;

class PpgJurnalKbm extends BaseModel
{
    public const KEGIATAN = [
        'PROGRES' => 'PROGRES', 'NASEHAT_5_UNSUR' => 'Nasehat 5 Unsur', 'KMM_KEPUTRIAN' => 'KMM/Keputrian', 'LAINNYA' => 'Kegiatan lain',
    ];
    public const FREKUENSI = ['HARIAN' => 'Harian', 'MINGGUAN' => 'Mingguan'];

    public static function tableName()
    {
        return 'ppg_jurnal_kbm';
    }

    public function rules()
    {
        return [
            [['frekuensi', 'mulai', 'selesai', 'materi_disampaikan'], 'required'],
            ['target_kelas_id', 'integer', 'min' => 1],
            ['frekuensi', 'in', 'range' => array_keys(self::FREKUENSI)],
            ['kegiatan', 'in', 'range' => array_keys(self::KEGIATAN)],
            [['mulai', 'selesai'], 'date', 'format' => 'php:Y-m-d'],
            ['selesai', 'compare', 'compareAttribute' => 'mulai', 'operator' => '>=', 'message' => 'Tanggal selesai harus sama atau setelah tanggal mulai.'],
            [['materi_disampaikan', 'catatan'], 'string', 'max' => 12000],
            ['jpl', 'number', 'min' => 0.01, 'max' => 9999.99, 'numberPattern' => '/^\d{1,4}(?:\.\d{1,2})?$/D'],
        ];
    }
}
