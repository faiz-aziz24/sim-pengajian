<?php

namespace common\models;

class PpgMateri extends BaseModel
{
    public static function tableName()
    {
        return 'mst_ppg_materi';
    }

    public function rules()
    {
        return [
            [['kode', 'komponen_kode', 'nama'], 'required'],
            ['kode', 'match', 'pattern' => '/^[A-Z0-9][A-Z0-9_-]{0,47}$/D'],
            ['kode', 'unique'],
            ['komponen_kode', 'string', 'max' => 32],
            ['nama', 'string', 'max' => 150],
        ];
    }
}
