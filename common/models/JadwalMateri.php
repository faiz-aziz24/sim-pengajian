<?php

namespace common\models;

class JadwalMateri extends BaseModel
{
    public const JENIS = ['ALQURAN' => 'Al-Qur’an', 'HADIS' => 'Hadis', 'CERAMAH' => 'Ceramah', 'LAINNYA' => 'Lainnya'];

    public static function tableName()
    {
        return 'materi_jadwal_pengajian';
    }

    public function rules()
    {
        return [
            [['jadwal_id', 'urutan', 'jenis'], 'required'],
            [['jadwal_id', 'urutan', 'pemateri_id'], 'integer', 'min' => 1],
            ['jenis', 'in', 'range' => array_keys(self::JENIS)],
            ['judul', 'string'],
            ['surat', 'string', 'max' => 120],
            ['ayat', 'string', 'max' => 100],
            ['pemateri_id', 'exist', 'targetClass' => Penceramah::class, 'targetAttribute' => 'id',
                'message' => 'Pemateri yang dipilih tidak ditemukan.'],
        ];
    }

    public function getPemateri()
    {
        return $this->hasOne(Penceramah::class, ['id' => 'pemateri_id']);
    }
}
