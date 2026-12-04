<?php
namespace common\models;

/** Model for `notification_log`. Generated from the v14 schema, not editable by Gii. */
class NotificationLog extends BaseModel
{
    public static function tableName() { return 'notification_log'; }
    public function rules() { return [
            [['jamaah_id', 'jenis_notifikasi', 'nomor_tujuan', 'isi_pesan'], 'required'],
            [['jamaah_id'], 'integer'],
            [['nomor_tujuan'], 'string', 'max' => 20],
            [['dedup_key'], 'string', 'max' => 128],
            [['attempts'], 'integer', 'min'=>0],
            [['next_retry_at'], 'safe'],
            [['jenis_notifikasi'], 'in', 'range' => ['WA_REMINDER','WA_OTP','WA_TAARUF','SYSTEM_BROADCAST']],
            [['status_kirim'], 'in', 'range' => ['PENDING','SENDING','SENT','FAILED']],
            [['created_at'], 'safe'],
            [['isi_pesan', 'response_gateway'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'jenis_notifikasi' => 'Jenis Notifikasi', 'nomor_tujuan' => 'Nomor Tujuan', 'isi_pesan' => 'Isi Pesan', 'status_kirim' => 'Status Kirim', 'response_gateway' => 'Response Gateway', 'created_at' => 'Created At', 'dedup_key' => 'Dedup Key', 'attempts' => 'Attempts', 'next_retry_at' => 'Next Retry At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
