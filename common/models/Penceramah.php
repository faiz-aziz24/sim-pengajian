<?php
namespace common\models;

/** Model for `penceramah`. Generated from the v14 schema, not editable by Gii. */
class Penceramah extends BaseModel
{
    public static function tableName() { return 'penceramah'; }
    public function rules() { return [
            [['jamaah_id'], 'required'],
            [['jamaah_id', 'is_penceramah_luar'], 'integer'],
            [['spesialisasi_materi'], 'string', 'max' => 150],
            [['created_at'], 'safe'],
            [['catatan'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'is_penceramah_luar' => 'Is Penceramah Luar', 'spesialisasi_materi' => 'Spesialisasi Materi', 'catatan' => 'Catatan', 'created_at' => 'Created At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
