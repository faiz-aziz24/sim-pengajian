<?php

namespace common\models;

class PpgIndikator extends BaseModel
{
    public const METODE = [
        'OBSERVASI' => 'Observasi', 'UNJUK_KERJA' => 'Unjuk kerja', 'LISAN' => 'Lisan',
        'PORTOFOLIO' => 'Portofolio', 'TERTULIS' => 'Tertulis',
    ];

    public static function tableName()
    {
        return 'mst_indikator_prestasi';
    }

    public function rules()
    {
        return [
            [['kurikulum_id', 'jenjang_kode', 'semester', 'kode_indikator', 'domain_kode', 'urutan', 'indikator', 'metode_penilaian'], 'required'],
            ['kurikulum_id', 'integer', 'min' => 1],
            ['semester', 'in', 'range' => [1, 2]],
            ['kode_indikator', 'match', 'pattern' => '/^[A-Z0-9][A-Z0-9_-]{0,47}$/D'],
            [['jenjang_kode', 'domain_kode'], 'string', 'max' => 24],
            ['urutan', 'integer', 'min' => 1, 'max' => 65535],
            [['indikator', 'catatan_rubrik'], 'string', 'max' => 12000],
            ['metode_penilaian', 'in', 'range' => array_keys(self::METODE)],
        ];
    }
}
