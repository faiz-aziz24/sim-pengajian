<?php
namespace common\models;

/** Model for `capaian_materi_individu`. Generated from the v14 schema, not editable by Gii. */
class CapaianMateriIndividu extends BaseModel
{
    public static function tableName() { return 'capaian_materi_individu'; }
    public function rules() { return [
            [['jamaah_id', 'target_materi_id', 'volume_tercapai', 'sumber_capaian', 'tanggal_pencapaian'], 'required'],
            [['jamaah_id', 'target_materi_id', 'volume_tercapai', 'jadwal_id', 'verified_by_jamaah_id'], 'integer'],
            [['sumber_capaian'], 'in', 'range' => ['PENGAJIAN_RUTIN','TRANSFER_LUAR_DAERAH','BELAJAR_MANDIRI_TASMI']],
            [['tanggal_pencapaian', 'created_at'], 'safe'],
            [['keterangan'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'target_materi_id' => 'Target Materi Id', 'volume_tercapai' => 'Volume Tercapai', 'sumber_capaian' => 'Sumber Capaian', 'jadwal_id' => 'Jadwal Id', 'tanggal_pencapaian' => 'Tanggal Pencapaian', 'keterangan' => 'Keterangan', 'verified_by_jamaah_id' => 'Verified By Jamaah Id', 'created_at' => 'Created At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }
    public function getTargetMateri() { return $this->hasOne(TargetMateri::class, ['id' => 'target_materi_id']); }
    public function getVerifiedByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'verified_by_jamaah_id']); }


}
