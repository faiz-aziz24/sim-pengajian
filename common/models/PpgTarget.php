<?php

namespace common\models;

class PpgTarget extends BaseModel
{
    public const BASIS_JPL = ['PER_MINGGU' => 'Per minggu', 'PER_SEMESTER' => 'Per semester'];

    public static function tableName()
    {
        return 'mst_target_materi';
    }

    public function rules()
    {
        return [
            [['kurikulum_id', 'jenjang_kode', 'semester', 'kode_target', 'materi_kode', 'judul', 'target_capaian', 'strategi_penyampaian', 'is_active'], 'required'],
            [['kurikulum_id'], 'integer', 'min' => 1],
            ['semester', 'in', 'range' => [1, 2]],
            ['kode_target', 'match', 'pattern' => '/^[A-Z0-9][A-Z0-9_-]{0,47}$/D', 'message' => 'Kode memakai huruf kapital, angka, tanda hubung, atau garis bawah.'],
            ['jenjang_kode', 'string', 'max' => 24],
            ['materi_kode', 'exist', 'targetClass' => PpgMateri::class, 'targetAttribute' => 'kode'],
            ['judul', 'string', 'max' => 180],
            [['target_capaian', 'strategi_penyampaian'], 'string', 'max' => 12000],
            ['bobot_jpl', 'number', 'min' => 0.01, 'max' => 9999.99, 'numberPattern' => '/^\d{1,4}(?:\.\d{1,2})?$/D'],
            ['basis_jpl', 'in', 'range' => array_keys(self::BASIS_JPL)],
            ['is_active', 'in', 'range' => [0, 1]],
        ];
    }

    public function attributeLabels()
    {
        return [
            'kurikulum_id' => 'Versi kurikulum', 'jenjang_kode' => 'Jenjang', 'semester' => 'Semester',
            'kode_target' => 'Kode target', 'materi_kode' => 'Materi', 'judul' => 'Judul',
            'target_capaian' => 'Target capaian', 'strategi_penyampaian' => 'Strategi penyampaian',
            'basis_jpl' => 'Basis JPL', 'bobot_jpl' => 'Bobot JPL', 'is_active' => 'Status target',
        ];
    }
}
