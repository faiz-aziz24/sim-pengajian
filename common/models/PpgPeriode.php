<?php

namespace common\models;

class PpgPeriode extends BaseModel
{
    public static function tableName()
    {
        return 'ppg_periode';
    }

    public function rules()
    {
        return [
            [['tahun_ajaran', 'semester', 'kurikulum_id', 'mulai', 'selesai'], 'required'],
            ['tahun_ajaran', 'match', 'pattern' => '/^20[0-9]{2}\/20[0-9]{2}$/D', 'message' => 'Gunakan format seperti 2026/2027.'],
            ['tahun_ajaran', 'validateYear'],
            ['semester', 'in', 'range' => [1, 2]],
            ['kurikulum_id', 'exist', 'targetClass' => PpgKurikulum::class, 'targetAttribute' => 'id'],
            [['mulai', 'selesai'], 'date', 'format' => 'php:Y-m-d'],
            ['selesai', 'compare', 'compareAttribute' => 'mulai', 'operator' => '>=', 'message' => 'Tanggal selesai harus sama atau setelah tanggal mulai.'],
        ];
    }

    public function validateYear($attribute): void
    {
        if (strlen((string) $this->$attribute) === 9 && (int) substr($this->$attribute, 0, 4) + 1 !== (int) substr($this->$attribute, 5)) {
            $this->addError($attribute, 'Tahun ajaran harus mencakup dua tahun berturut-turut.');
        }
    }

    public function getLabel(): string
    {
        return $this->tahun_ajaran . ' · Semester ' . $this->semester;
    }
}
