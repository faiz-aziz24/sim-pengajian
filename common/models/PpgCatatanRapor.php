<?php

namespace common\models;

class PpgCatatanRapor extends BaseModel
{
    public static function tableName()
    {
        return 'ppg_catatan_rapor';
    }

    public function rules()
    {
        return [
            ['catatan', 'string', 'max' => 3000],
            [['nama_orang_tua', 'nama_ketua_ppg'], 'string', 'max' => 100],
        ];
    }

    public function attributeLabels()
    {
        return [
            'catatan' => 'Catatan perkembangan dari muballigh',
            'nama_orang_tua' => 'Nama orang tua/wali',
            'nama_ketua_ppg' => 'Nama Ketua PPG',
        ];
    }
}
