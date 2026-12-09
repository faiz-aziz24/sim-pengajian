<?php
namespace common\models;

/** Model for `transaksi_infaq_jamaah`. Generated from the v14 schema, not editable by Gii. */
class TransaksiInfaqJamaah extends BaseModel
{
    public static function tableName() { return 'transaksi_infaq_jamaah'; }
    public function rules() { return [
            [['pos_infaq_id', 'nominal', 'tanggal_transaksi', 'dicatat_by_jamaah_id'], 'required'],
            ['jamaah_id', 'required', 'when' => static fn (self $receipt) => $receipt->sumber !== 'PENGAJIAN'],
            [['jamaah_id', 'pos_infaq_id', 'dicatat_by_jamaah_id'], 'integer'],
            [['nominal'], 'number', 'min' => 0],
            [['periode_bulan'], 'string', 'max' => 7],
            [['keterangan'], 'string', 'max' => 255],
            [['tanggal_transaksi', 'created_at'], 'safe'],
            [['client_reference'], 'string', 'max' => 64]
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'pos_infaq_id' => 'Pos Infaq Id', 'nominal' => 'Nominal', 'periode_bulan' => 'Periode Bulan', 'tanggal_transaksi' => 'Tanggal Transaksi', 'keterangan' => 'Keterangan', 'dicatat_by_jamaah_id' => 'Dicatat By Jamaah Id', 'created_at' => 'Created At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }
    public function getPosInfaq() { return $this->hasOne(PosInfaq::class, ['id' => 'pos_infaq_id']); }
    public function getDicatatByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'dicatat_by_jamaah_id']); }

    public function cashArea(string $level)
    {
        return match ($level) {
            'KELOMPOK' => $this->asal_kelompok_id ?? $this->jamaah?->kelompok_id,
            'DESA' => $this->asal_desa_id ?? $this->jamaah?->kelompok?->desa_id,
            'DAERAH', 'PUSAT' => $this->asal_daerah_id ?? $this->jamaah?->kelompok?->desa?->daerah_id,
        };
    }


}
