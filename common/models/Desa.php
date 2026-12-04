<?php
namespace common\models;

/** Model for `desa`. Generated from the v14 schema, not editable by Gii. */
class Desa extends BaseModel
{
    public static function tableName() { return 'desa'; }
    public function rules() { return [
            [['daerah_id', 'nama_desa'], 'required'],
            [['daerah_id'], 'integer'],
            [['daerah_id'], 'exist', 'targetClass' => Daerah::class, 'targetAttribute' => 'id', 'message' => 'Daerah induk tidak ditemukan.'],
            [['kode_desa'], 'string', 'max' => 20],
            [['nama_desa'], 'string', 'max' => 100],
            [['created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'daerah_id' => 'Daerah Id', 'kode_desa' => 'Kode Desa', 'nama_desa' => 'Nama Desa', 'created_at' => 'Created At']; }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }


}
