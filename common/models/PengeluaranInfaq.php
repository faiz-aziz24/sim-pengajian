<?php
namespace common\models;

/** Model for `pengeluaran_infaq`. Generated from the v14 schema, not editable by Gii. */
class PengeluaranInfaq extends BaseModel
{
    public const CATEGORIES = [
        'RENOVASI_FISIK', 'PEMBANGUNAN_MASJID', 'PEMBELIAN_ASET_TANAH', 'OPERASIONAL_PENGAJIAN',
        'SANTUNAN_KEMATIAN', 'BANTUAN_SOSIAL', 'LAINNYA',
    ];

    public static function tableName() { return 'pengeluaran_infaq'; }
    public function rules() { return [
            [['pos_infaq_id', 'tingkat_wilayah', 'nominal', 'kategori_pengeluaran', 'judul_pengeluaran', 'tanggal_pengeluaran', 'dicatat_by_jamaah_id'], 'required'],
            [['pos_infaq_id', 'daerah_id', 'desa_id', 'kelompok_id', 'dicatat_by_jamaah_id'], 'integer'],
            [['nominal'], 'number', 'min' => 0],
            [['judul_pengeluaran'], 'string', 'max' => 150],
            [['bukti_nota_path'], 'string', 'max' => 255],
            [['tingkat_wilayah'], 'in', 'range' => ['KELOMPOK','DESA','DAERAH','PUSAT']],
            [['kategori_pengeluaran'], 'in', 'range' => self::CATEGORIES],
            [['tanggal_pengeluaran', 'created_at'], 'safe'],
            [['rincian_penggunaan'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'pos_infaq_id' => 'Pos Infaq Id', 'tingkat_wilayah' => 'Tingkat Wilayah', 'daerah_id' => 'Daerah Id', 'desa_id' => 'Desa Id', 'kelompok_id' => 'Kelompok Id', 'nominal' => 'Nominal', 'kategori_pengeluaran' => 'Kategori Pengeluaran', 'judul_pengeluaran' => 'Judul Pengeluaran', 'rincian_penggunaan' => 'Rincian Penggunaan', 'bukti_nota_path' => 'Bukti Nota Path', 'tanggal_pengeluaran' => 'Tanggal Pengeluaran', 'dicatat_by_jamaah_id' => 'Dicatat By Jamaah Id', 'created_at' => 'Created At']; }
    public function getPosInfaq() { return $this->hasOne(PosInfaq::class, ['id' => 'pos_infaq_id']); }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }
    public function getDesa() { return $this->hasOne(Desa::class, ['id' => 'desa_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }
    public function getDicatatByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'dicatat_by_jamaah_id']); }


}
