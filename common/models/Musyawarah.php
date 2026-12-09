<?php
namespace common\models;

/** Model for `musyawarah`. Generated from the v14 schema, not editable by Gii. */
class Musyawarah extends BaseModel
{
    public const MUDA_MUDI = 'MUSYAWARAH_MUDA_MUDI';

    public static function tableName() { return 'musyawarah'; }
    public function rules() { return [
            [['tingkat_wilayah', 'jenis_musyawarah', 'judul_musyawarah', 'waktu_mulai', 'waktu_selesai', 'lokasi_tempat', 'created_by_jamaah_id'], 'required'],
            [['daerah_id', 'desa_id', 'kelompok_id', 'created_by_jamaah_id'], 'integer'],
            [['judul_musyawarah', 'lokasi_tempat'], 'string', 'max' => 150],
            [['catatan'], 'string'],
            [['tingkat_wilayah'], 'in', 'range' => ['DAERAH','DESA','KELOMPOK']],
            [['jenis_musyawarah'], 'in', 'range' => ['RUTIN_BULANAN','RUTIN_PEKANAN','MUSYAWARAH_5_UNSUR','MUSYAWARAH_PPG','INSIDENTAL_PROGRAM',self::MUDA_MUDI]],
            [['status_musyawarah'], 'in', 'range' => ['PLANNED','ONGOING','COMPLETED','CANCELLED']],
            [['waktu_mulai', 'waktu_selesai', 'created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'tingkat_wilayah' => 'Tingkat Wilayah', 'daerah_id' => 'Daerah Id', 'desa_id' => 'Desa Id', 'kelompok_id' => 'Kelompok Id', 'jenis_musyawarah' => 'Jenis Musyawarah', 'judul_musyawarah' => 'Judul Musyawarah', 'waktu_mulai' => 'Waktu Mulai', 'waktu_selesai' => 'Waktu Selesai', 'lokasi_tempat' => 'Lokasi Tempat', 'status_musyawarah' => 'Status Musyawarah', 'created_by_jamaah_id' => 'Created By Jamaah Id', 'created_at' => 'Created At']; }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }
    public function getDesa() { return $this->hasOne(Desa::class, ['id' => 'desa_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }
    public function getCreatedByJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'created_by_jamaah_id']); }


}
