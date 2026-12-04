<?php
namespace common\models;

/** Model for `keluarga`. Generated from the v14 schema, not editable by Gii. */
class Keluarga extends BaseModel
{
    public static function tableName() { return 'keluarga'; }
    public function rules() { return [
            [['no_kk'], 'required'],
            [['kepala_keluarga_id'], 'integer'],
            [['no_kk'], 'string', 'max' => 20],
            [['created_at'], 'safe'],
            [['alamat_domisili'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'no_kk' => 'No Kk', 'kepala_keluarga_id' => 'Kepala Keluarga Id', 'alamat_domisili' => 'Alamat Domisili', 'created_at' => 'Created At']; }


}
