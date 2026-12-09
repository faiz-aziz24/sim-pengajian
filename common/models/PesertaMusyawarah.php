<?php
namespace common\models;

/** Model for `peserta_musyawarah`. Generated from the v14 schema, not editable by Gii. */
class PesertaMusyawarah extends BaseModel
{
    public static function tableName() { return 'peserta_musyawarah'; }
    public function rules() { return [
            [['musyawarah_id', 'jamaah_id'], 'required'],
            [['musyawarah_id', 'jamaah_id'], 'integer'],
            [['offline_event_id'], 'string', 'max' => 64],
            [['keterangan'], 'string', 'max' => 255],
            [['status_kehadiran'], 'in', 'range' => ['UNDANGAN','HADIR','IZIN','SAKIT','ALPA']],
            [['waktu_presensi', 'created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'musyawarah_id' => 'Musyawarah Id', 'jamaah_id' => 'Jamaah Id', 'status_kehadiran' => 'Status Kehadiran', 'waktu_presensi' => 'Waktu Presensi', 'keterangan' => 'Keterangan', 'created_at' => 'Created At']; }
    public function getMusyawarah() { return $this->hasOne(Musyawarah::class, ['id' => 'musyawarah_id']); }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
