<?php
namespace common\models;

/** Model for `penyaluran_infaq_berjenjang`. Generated from the v14 schema, not editable by Gii. */
class PenyaluranInfaqBerjenjang extends BaseModel
{
    public static function tableName() { return 'penyaluran_infaq_berjenjang'; }
    public function rules() { return [
            [['transaksi_infaq_id', 'tingkat_asal', 'tingkat_tujuan', 'nominal'], 'required'],
            [['transaksi_infaq_id', 'diserahkan_by_jamaah_id', 'diterima_by_jamaah_id'], 'integer'],
            [['nominal'], 'number', 'min' => 0],
            [['tingkat_asal'], 'in', 'range' => ['KELOMPOK','DESA','DAERAH']],
            [['tingkat_tujuan'], 'in', 'range' => ['DESA','DAERAH','PUSAT']],
            [['status_penyaluran'], 'in', 'range' => ['PENDING','DISERAHKAN','DITERIMA']],
            [['tanggal_penyerahan', 'created_at'], 'safe'],
            [['catatan_penyaluran'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'transaksi_infaq_id' => 'Transaksi Infaq Id', 'tingkat_asal' => 'Tingkat Asal', 'tingkat_tujuan' => 'Tingkat Tujuan', 'nominal' => 'Nominal', 'status_penyaluran' => 'Status Penyaluran', 'tanggal_penyerahan' => 'Tanggal Penyerahan', 'diserahkan_by_jamaah_id' => 'Diserahkan By Jamaah Id', 'diterima_by_jamaah_id' => 'Diterima By Jamaah Id', 'catatan_penyaluran' => 'Catatan Penyaluran', 'created_at' => 'Created At']; }
    public function getTransaksiInfaq() { return $this->hasOne(TransaksiInfaqJamaah::class, ['id' => 'transaksi_infaq_id']); }
    public function getDiserahkanByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'diserahkan_by_jamaah_id']); }
    public function getDiterimaByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'diterima_by_jamaah_id']); }


}
