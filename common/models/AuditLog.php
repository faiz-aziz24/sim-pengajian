<?php
namespace common\models;

/** Model for `audit_log`. Generated from the v14 schema, not editable by Gii. */
class AuditLog extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'audit_log'; }
    public function rules() { return [
            [['action_name', 'module_name'], 'required'],
            [['jamaah_id'], 'integer'],
            [['action_name'], 'string', 'max' => 100],
            [['module_name'], 'string', 'max' => 50],
            [['ip_address'], 'string', 'max' => 45],
            [['created_at'], 'safe'],
            [['user_agent', 'old_values', 'new_values'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'action_name' => 'Action Name', 'module_name' => 'Module Name', 'ip_address' => 'Ip Address', 'user_agent' => 'User Agent', 'old_values' => 'Old Values', 'new_values' => 'New Values', 'created_at' => 'Created At']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }


}
