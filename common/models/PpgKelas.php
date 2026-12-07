<?php

namespace common\models;

class PpgKelas extends BaseModel
{
    public static function tableName()
    {
        return 'ppg_kelas';
    }

    public function rules()
    {
        return [
            [['jenjang_kode', 'kelompok_id', 'periode_id'], 'required'],
            [['kelompok_id', 'periode_id', 'wali_id', 'muballigh_id'], 'integer', 'min' => 1],
            ['jenjang_kode', 'string', 'max' => 24],
            ['kelompok_id', 'exist', 'targetClass' => Kelompok::class, 'targetAttribute' => 'id'],
        ];
    }

    public function getPeriode() { return $this->hasOne(PpgPeriode::class, ['id' => 'periode_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }
}
