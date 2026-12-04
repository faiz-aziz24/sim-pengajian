<?php
namespace common\models;

/** Model for `infaq_pengajian`. Generated from the v14 schema, not editable by Gii. */
class InfaqPengajian extends BaseModel
{
    public static function tableName() { return 'infaq_pengajian'; }
    public function rules() { return [
            [['jadwal_id', 'dicatat_by_jamaah_id'], 'required'],
            [['jadwal_id', 'dicatat_by_jamaah_id'], 'integer'],
            [['jumlah_infaq'], 'number', 'min' => 0],
            [['catatan'], 'string', 'max' => 255],
            [['created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jadwal_id' => 'Jadwal Id', 'jumlah_infaq' => 'Jumlah Infaq', 'catatan' => 'Catatan', 'dicatat_by_jamaah_id' => 'Dicatat By Jamaah Id', 'created_at' => 'Created At']; }
    public function getJadwal() { return $this->hasOne(JadwalPengajian::class, ['id' => 'jadwal_id']); }
    public function getDicatatByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'dicatat_by_jamaah_id']); }


}
