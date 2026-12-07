<?php

namespace common\models;

use yii\db\ActiveRecord;

class PpgProgresIndividu extends ActiveRecord
{
    public const STATUS = [0 => 'Belum Mulai', 1 => 'Proses', 2 => 'Lancar/Tuntas'];

    public static function tableName()
    {
        return 'ppg_progres_individu';
    }
}
