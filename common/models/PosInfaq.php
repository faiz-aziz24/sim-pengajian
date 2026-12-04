<?php
namespace common\models;

/** Model for `pos_infaq`. Generated from the v14 schema, not editable by Gii. */
class PosInfaq extends BaseModel
{
    public static function tableName() { return 'pos_infaq'; }
    public function rules() { return [
            [['kode_pos', 'nama_pos', 'jenis_pos', 'tingkat_penerima'], 'required'],
            [['daerah_id', 'desa_id', 'kelompok_id', 'is_active'], 'integer'],
            [['kode_pos'], 'string', 'max' => 30],
            [['nama_pos'], 'string', 'max' => 150],
            [['jenis_pos'], 'in', 'range' => ['RUTIN_BULANAN','INSIDENTAL_PROGRAM']],
            [['tingkat_penerima'], 'in', 'range' => ['KELOMPOK','DESA','DAERAH','PUSAT']],
            [['created_at'], 'safe'],
            [['deskripsi'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'kode_pos' => 'Kode Pos', 'nama_pos' => 'Nama Pos', 'jenis_pos' => 'Jenis Pos', 'tingkat_penerima' => 'Tingkat Penerima', 'daerah_id' => 'Daerah Id', 'desa_id' => 'Desa Id', 'kelompok_id' => 'Kelompok Id', 'deskripsi' => 'Deskripsi', 'is_active' => 'Is Active', 'created_at' => 'Created At']; }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }
    public function getDesa() { return $this->hasOne(Desa::class, ['id' => 'desa_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }


}
