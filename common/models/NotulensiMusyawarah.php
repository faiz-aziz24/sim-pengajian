<?php
namespace common\models;

/** Model for `notulensi_musyawarah`. Generated from the v14 schema, not editable by Gii. */
class NotulensiMusyawarah extends BaseModel
{
    public static function tableName() { return 'notulensi_musyawarah'; }
    public function rules() { return [
            [['musyawarah_id', 'pembahasan', 'keputusan', 'rencana_tindak_lanjut', 'notulis_jamaah_id'], 'required'],
            [['musyawarah_id', 'notulis_jamaah_id', 'disahkan_by_jamaah_id'], 'integer'],
            [['status_pengesahan', 'disahkan_at', 'broadcast_at'], 'string', 'max' => 255],
            [['created_at'], 'safe'],
            [['pembahasan', 'keputusan', 'rencana_tindak_lanjut'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'musyawarah_id' => 'Musyawarah Id', 'pembahasan' => 'Pembahasan', 'keputusan' => 'Keputusan', 'rencana_tindak_lanjut' => 'Rencana Tindak Lanjut', 'notulis_jamaah_id' => 'Notulis Jamaah Id', 'created_at' => 'Created At', 'status_pengesahan' => 'Status Pengesahan', 'disahkan_by_jamaah_id' => 'Disahkan By Jamaah Id', 'disahkan_at' => 'Disahkan At', 'broadcast_at' => 'Broadcast At']; }
    public function getMusyawarah() { return $this->hasOne(Musyawarah::class, ['id' => 'musyawarah_id']); }
    public function getNotulisJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'notulis_jamaah_id']); }


}
