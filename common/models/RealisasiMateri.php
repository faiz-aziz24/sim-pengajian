<?php
namespace common\models;

/** Model for `realisasi_materi`. Generated from the v14 schema, not editable by Gii. */
class RealisasiMateri extends BaseModel
{
    public static function tableName() { return 'realisasi_materi'; }
    public function rules() { return [
            [['jadwal_id', 'target_materi_id', 'volume_tercapai'], 'required'],
            [['jadwal_id', 'target_materi_id', 'volume_tercapai'], 'integer'],
            [['created_at'], 'safe'],
            [['catatan_pembelajaran'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jadwal_id' => 'Jadwal Id', 'target_materi_id' => 'Target Materi Id', 'volume_tercapai' => 'Volume Tercapai', 'catatan_pembelajaran' => 'Catatan Pembelajaran', 'created_at' => 'Created At']; }
    public function getJadwal() { return $this->hasOne(JadwalPengajian::class, ['id' => 'jadwal_id']); }
    public function getTargetMateri() { return $this->hasOne(TargetMateri::class, ['id' => 'target_materi_id']); }


}
