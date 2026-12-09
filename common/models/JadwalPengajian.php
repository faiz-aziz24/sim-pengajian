<?php
namespace common\models;

/** Model for `jadwal_pengajian`. Generated from the v14 schema, not editable by Gii. */
class JadwalPengajian extends BaseModel
{
    public const AGENDA_TYPES = ['UMUM'=>'Pengajian Umum', 'GENERUS'=>'Pengajian Generus'];
    public static function tableName() { return 'jadwal_pengajian'; }
    public function rules() { return [
            [['tingkat', 'judul_kegiatan', 'waktu_mulai', 'waktu_selesai', 'lokasi_masjid_id'], 'required'],
            [['daerah_id', 'desa_id', 'kelompok_id', 'lokasi_masjid_id', 'created_by_jamaah_id'], 'integer'],
            [['penceramah_id', 'pemateri_alquran_id', 'pemateri_hadis_id'], 'integer'],
            [['penceramah_id', 'pemateri_alquran_id', 'pemateri_hadis_id'], 'exist', 'targetClass' => Penceramah::class, 'targetAttribute' => 'id', 'message' => 'Pemateri yang dipilih tidak ditemukan.'],
            [['judul_kegiatan'], 'string', 'max' => 150],
            [['surat_alquran'], 'string', 'max' => 120],
            [['ayat_alquran'], 'string', 'max' => 100],
            [['materi_hadis', 'materi_ceramah'], 'string'],
            [['tingkat'], 'in', 'range' => ['DAERAH','DESA','KELOMPOK']],
            [['jenis_agenda'], 'in', 'range' => array_keys(self::AGENDA_TYPES)],
            [['status_kegiatan'], 'in', 'range' => ['PLANNED','ONGOING','COMPLETED','CANCELLED']],
            [['waktu_mulai', 'waktu_selesai'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
            [['created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'tingkat' => 'Tingkat', 'daerah_id' => 'Daerah Id', 'desa_id' => 'Desa Id', 'kelompok_id' => 'Kelompok Id', 'penceramah_id' => 'Penceramah Id', 'judul_kegiatan' => 'Judul Kegiatan', 'waktu_mulai' => 'Waktu Mulai', 'waktu_selesai' => 'Waktu Selesai', 'lokasi_masjid_id' => 'Lokasi Masjid Id', 'status_kegiatan' => 'Status Kegiatan', 'created_by_jamaah_id' => 'Created By Jamaah Id', 'created_at' => 'Created At']; }
    public function getPenceramah() { return $this->hasOne(Penceramah::class, ['id' => 'penceramah_id']); }
    public function getPemateriAlquran() { return $this->hasOne(Penceramah::class, ['id' => 'pemateri_alquran_id']); }
    public function getPemateriHadis() { return $this->hasOne(Penceramah::class, ['id' => 'pemateri_hadis_id']); }
    public function getMateri() { return $this->hasMany(JadwalMateri::class, ['jadwal_id' => 'id'])->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC]); }
    public function getLokasiMasjid() { return $this->hasOne(Kelompok::class, ['id' => 'lokasi_masjid_id']); }
    public function getCreatedByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'created_by_jamaah_id']); }


}
