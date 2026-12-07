<?php
namespace common\models;

/** Model for `kriteria_taaruf`. Generated from the v14 schema, not editable by Gii. */
class KriteriaTaaruf extends BaseModel
{
    public const INPUT_FIELDS = ['min_usia', 'max_usia', 'min_presensi_pct', 'min_materi_pct', 'catatan_kriteria'];

    public static function tableName() { return 'kriteria_taaruf'; }

    public function rules()
    {
        return [
            [['jamaah_id', 'min_usia', 'max_usia', 'min_presensi_pct', 'min_materi_pct'], 'required'],
            ['jamaah_id', 'integer'],
            [['min_usia', 'max_usia'], 'integer', 'min' => 18],
            ['max_usia', 'validateAgeRange'],
            [['min_presensi_pct', 'min_materi_pct'], 'number', 'min' => 0, 'max' => 100],
            ['created_at', 'safe'],
            ['catatan_kriteria', 'string'],
        ];
    }

    public function validateAgeRange($attribute): void
    {
        if (!$this->hasErrors('min_usia')
            && ($this->max_usia < $this->min_usia || $this->max_usia > $this->min_usia + 70)) {
            $this->addError($attribute, 'Usia maksimal harus sama atau lebih tinggi dari usia minimal, dengan selisih maksimal 70 tahun.');
        }
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID', 'jamaah_id' => 'Jamaah', 'min_usia' => 'Usia minimal pasangan', 'max_usia' => 'Usia maksimal pasangan',
            'min_presensi_pct' => 'Presensi minimal (%)', 'min_materi_pct' => 'Capaian Mengaji minimal (%)',
            'catatan_kriteria' => 'Catatan kriteria', 'created_at' => 'Waktu dibuat',
        ];
    }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
