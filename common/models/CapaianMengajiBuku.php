<?php

namespace common\models;

use yii\db\ActiveRecord;

class CapaianMengajiBuku extends ActiveRecord
{
    public const JENIS = [
        'tilawati' => 'Tilawati',
        'kumpulan-hadis' => 'Kumpulan Hadis',
        'kutubus-sittah' => 'Kutubus Sittah',
    ];

    public static function tableName()
    {
        return 'capaian_mengaji_buku';
    }

    public function rules()
    {
        return [
            [['judul', 'jumlah_halaman'], 'required'],
            ['judul', 'string', 'max' => 150],
            ['edisi', 'string', 'max' => 100],
            ['jumlah_halaman', 'integer', 'min' => 1, 'max' => 65535],
            ['jenis', 'in', 'range' => array_keys(self::JENIS)],
        ];
    }

    public function labelJudul(): string
    {
        return $this->jenis === 'tilawati' ? 'Jilid Tilawati' : 'Nama Kitab';
    }
}
