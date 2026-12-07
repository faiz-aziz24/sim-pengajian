<?php

namespace common\models;

class PpgKurikulum extends BaseModel
{
    public const STATUS = ['DRAF' => 'Draf', 'TERBIT' => 'Terbit', 'ARSIP' => 'Arsip'];

    public static function tableName()
    {
        return 'mst_ppg_kurikulum';
    }

    public function rules()
    {
        return [
            [['kode_versi', 'judul', 'rujukan', 'status'], 'required'],
            ['kode_versi', 'match', 'pattern' => '/^[A-Z0-9][A-Z0-9_-]{0,39}$/D'],
            ['kode_versi', 'unique'],
            ['judul', 'string', 'max' => 150],
            ['rujukan', 'string', 'max' => 255],
            ['status', 'in', 'range' => array_keys(self::STATUS)],
        ];
    }
}
