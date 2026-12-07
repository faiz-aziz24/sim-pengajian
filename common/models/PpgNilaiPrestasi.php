<?php

namespace common\models;

use yii\db\ActiveRecord;

class PpgNilaiPrestasi extends ActiveRecord
{
    public const SKALA = [5 => 'Sangat Baik', 4 => 'Baik', 3 => 'Cukup', 2 => 'Kurang', 1 => 'Sangat Kurang'];

    public static function tableName()
    {
        return 'ppg_nilai_prestasi';
    }
}
