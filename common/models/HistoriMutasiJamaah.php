<?php
namespace common\models;

/** Model for `histori_mutasi_jamaah`. Generated from the v14 schema, not editable by Gii. */
class HistoriMutasiJamaah extends BaseModel
{
    public static function tableName() { return 'histori_mutasi_jamaah'; }
    public function rules() { return [
            [['jamaah_id', 'status_lama', 'status_baru', 'tanggal_mutasi'], 'required'],
            [['jamaah_id', 'dicatat_by_jamaah_id'], 'integer'],
            [['status_lama'], 'in', 'range' => ['AKTIF','MERANTAU','KELUAR_DAERAH','MENINGGAL','PINDAH_FAHAM','PENCERAMAH_LUAR']],
            [['status_baru'], 'in', 'range' => ['AKTIF','MERANTAU','KELUAR_DAERAH','MENINGGAL','PINDAH_FAHAM','PENCERAMAH_LUAR']],
            [['tanggal_mutasi', 'created_at'], 'safe'],
            [['alasan_mutasi'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'status_lama' => 'Status Lama', 'status_baru' => 'Status Baru', 'tanggal_mutasi' => 'Tanggal Mutasi', 'alasan_mutasi' => 'Alasan Mutasi', 'dicatat_by_jamaah_id' => 'Dicatat By Jamaah Id', 'created_at' => 'Created At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }
    public function getDicatatByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'dicatat_by_jamaah_id']); }


}
