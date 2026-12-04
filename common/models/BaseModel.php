<?php
namespace common\models;
use yii\db\ActiveRecord;
use common\behaviors\AuditBehavior;
class BaseModel extends ActiveRecord
{
    public function behaviors() { return ['audit' => ['class' => AuditBehavior::class]]; }
}
