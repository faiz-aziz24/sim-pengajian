<?php

namespace common\models;

use yii\db\ActiveRecord;

class RiwayatFotoJamaah extends ActiveRecord
{
    public static function tableName()
    {
        return 'riwayat_foto_jamaah';
    }

    public function getJamaah()
    {
        return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']);
    }
}
