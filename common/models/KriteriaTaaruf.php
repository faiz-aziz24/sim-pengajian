<?php
namespace common\models;

/** Model for `kriteria_taaruf`. Generated from the v14 schema, not editable by Gii. */
class KriteriaTaaruf extends BaseModel
{
    public static function tableName() { return 'kriteria_taaruf'; }
    public function rules() { return [
            [['jamaah_id'], 'required'],
            [['jamaah_id', 'min_usia', 'max_usia'], 'integer'],
            [['min_presensi_pct', 'min_materi_pct'], 'number', 'min' => 0],
            [['created_at'], 'safe'],
            [['catatan_kriteria'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'min_usia' => 'Min Usia', 'max_usia' => 'Max Usia', 'min_presensi_pct' => 'Min Presensi Pct', 'min_materi_pct' => 'Min Materi Pct', 'catatan_kriteria' => 'Catatan Kriteria', 'created_at' => 'Created At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
