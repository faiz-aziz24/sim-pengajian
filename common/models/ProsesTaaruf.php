<?php
namespace common\models;

/** Model for `proses_taaruf`. Generated from the v14 schema, not editable by Gii. */
class ProsesTaaruf extends BaseModel
{
    public const STATUS_LABELS = [
        'REKOMENDASI' => 'Rekomendasi', 'PENGAJUAN' => 'Pengajuan', 'PROSES_TAARUF' => 'Proses Ta’aruf',
        'DISETUJUI' => 'Disetujui', 'BATAL' => 'Batal', 'MENIKAH' => 'Menikah',
    ];
    public const BLOCKING_STATUSES = ['REKOMENDASI', 'PENGAJUAN', 'PROSES_TAARUF', 'DISETUJUI', 'MENIKAH'];
    public const TRANSITIONS = [
        'REKOMENDASI' => ['PENGAJUAN' => 'Ajukan', 'BATAL' => 'Batalkan'],
        'PENGAJUAN' => ['PROSES_TAARUF' => 'Mulai Ta’aruf', 'BATAL' => 'Batalkan'],
        'PROSES_TAARUF' => ['DISETUJUI' => 'Setujui', 'BATAL' => 'Batalkan'],
        'DISETUJUI' => ['MENIKAH' => 'Catat Akad', 'BATAL' => 'Batalkan'],
    ];
    public const DECIDERS = [
        'PRIA' => 'Pria', 'WANITA' => 'Wanita', 'PEMBINA' => 'Pembina',
        'KELUARGA_PRIA' => 'Keluarga Pria', 'KELUARGA_WANITA' => 'Keluarga Wanita',
    ];

    public static function tableName() { return 'proses_taaruf'; }
    public function rules() { return [
            [['pria_jamaah_id', 'wanita_jamaah_id'], 'required'],
            [['pria_jamaah_id', 'wanita_jamaah_id', 'pembina_jamaah_id'], 'integer'],
            [['score_presensi_pria', 'score_materi_pria', 'score_shodaqoh_pria', 'score_presensi_wanita', 'score_materi_wanita', 'score_shodaqoh_wanita'], 'number', 'min' => 0],
            [['status_proses'], 'in', 'range' => array_keys(self::STATUS_LABELS)],
            [['pihak_pengambil_keputusan'], 'in', 'range' => array_keys(self::DECIDERS)],
            [['tanggal_mulai', 'tanggal_selesai', 'created_at', 'updated_at'], 'safe'],
            [['tanggal_akad'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['alasan_keputusan', 'catatan_pembina'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'pria_jamaah_id' => 'Pria Jamaah Id', 'wanita_jamaah_id' => 'Wanita Jamaah Id', 'score_presensi_pria' => 'Score Presensi Pria', 'score_materi_pria' => 'Score Materi Pria', 'score_shodaqoh_pria' => 'Score Shodaqoh Pria', 'score_presensi_wanita' => 'Score Presensi Wanita', 'score_materi_wanita' => 'Score Materi Wanita', 'score_shodaqoh_wanita' => 'Score Shodaqoh Wanita', 'status_proses' => 'Status Proses', 'pembina_jamaah_id' => 'Pembina Jamaah Id', 'tanggal_mulai' => 'Tanggal Mulai', 'tanggal_selesai' => 'Tanggal Selesai', 'pihak_pengambil_keputusan' => 'Pihak Pengambil Keputusan', 'alasan_keputusan' => 'Alasan Keputusan', 'catatan_pembina' => 'Catatan Pembina', 'created_at' => 'Created At', 'updated_at' => 'Updated At']; }
    public function getPriaJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'pria_jamaah_id']); }
    public function getWanitaJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'wanita_jamaah_id']); }
    public function getPembinaJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'pembina_jamaah_id']); }

    public function isWaitingForKk(): bool
    {
        return $this->status_proses === 'MENIKAH' && (!$this->priaJamaah?->keluarga_id
            || (string) $this->priaJamaah->keluarga_id !== (string) $this->wanitaJamaah?->keluarga_id);
    }

}
