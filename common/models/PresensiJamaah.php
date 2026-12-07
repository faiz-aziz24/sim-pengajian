<?php
namespace common\models;

/** Model for `presensi_jamaah`. Generated from the v14 schema, not editable by Gii. */
class PresensiJamaah extends BaseModel
{
    public const STATUS_LABELS = ['HADIR' => 'Hadir', 'IZIN' => 'Izin', 'SAKIT' => 'Sakit', 'ALPA' => 'Alpa'];

    public static function tableName() { return 'presensi_jamaah'; }
    public function rules() { return [
            [['jadwal_id', 'jamaah_id', 'status_kehadiran'], 'required'],
            [['jadwal_id', 'jamaah_id', 'is_offline_sync'], 'integer'],
            [['keterangan', 'offline_event_id'], 'string', 'max' => 255],
            [['status_kehadiran'], 'in', 'range' => array_keys(self::STATUS_LABELS)],
            [['waktu_presensi', 'created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jadwal_id' => 'Jadwal Id', 'jamaah_id' => 'Jamaah Id', 'status_kehadiran' => 'Status Kehadiran', 'waktu_presensi' => 'Waktu Presensi', 'keterangan' => 'Keterangan', 'is_offline_sync' => 'Is Offline Sync', 'created_at' => 'Created At', 'offline_event_id' => 'Offline Event Id']; }
    public function getJadwal() { return $this->hasOne(JadwalPengajian::class, ['id' => 'jadwal_id']); }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
