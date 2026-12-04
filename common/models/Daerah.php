<?php
namespace common\models;

/** Model for `daerah`. Generated from the v14 schema, not editable by Gii. */
class Daerah extends BaseModel
{
    public static function tableName() { return 'daerah'; }
    public function rules() { return [
            [['nama_daerah'], 'required'],
            [['kode_daerah'], 'string', 'max' => 20],
            [['nama_daerah'], 'string', 'max' => 100],
            [['created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'kode_daerah' => 'Kode Daerah', 'nama_daerah' => 'Nama Daerah', 'created_at' => 'Created At']; }


}
