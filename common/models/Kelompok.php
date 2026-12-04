<?php
namespace common\models;

/** Model for `kelompok`. Generated from the v14 schema, not editable by Gii. */
class Kelompok extends BaseModel
{
    public static function tableName() { return 'kelompok'; }
    public function rules() { return [
            [['desa_id', 'nama_kelompok', 'nama_masjid'], 'required'],
            [['desa_id'], 'integer'],
            [['desa_id'], 'exist', 'targetClass' => Desa::class, 'targetAttribute' => 'id', 'message' => 'Desa induk tidak ditemukan.'],
            [['kode_kelompok'], 'string', 'max' => 20],
            [['nama_kelompok', 'nama_masjid'], 'string', 'max' => 100],
            [['created_at'], 'safe'],
            [['alamat_masjid'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'desa_id' => 'Desa Id', 'kode_kelompok' => 'Kode Kelompok', 'nama_kelompok' => 'Nama Kelompok', 'nama_masjid' => 'Nama Masjid', 'alamat_masjid' => 'Alamat Masjid', 'created_at' => 'Created At']; }
    public function getDesa() { return $this->hasOne(Desa::class, ['id' => 'desa_id']); }


}
