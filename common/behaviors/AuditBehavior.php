<?php
namespace common\behaviors;
use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;
use common\models\AuditLog;
class AuditBehavior extends Behavior
{
    private $old = [];
    public function events() { return [ActiveRecord::EVENT_AFTER_FIND => 'capture', ActiveRecord::EVENT_AFTER_INSERT => 'created', ActiveRecord::EVENT_AFTER_UPDATE => 'changed', ActiveRecord::EVENT_AFTER_DELETE => 'deleted']; }
    public function capture() { $this->old = $this->owner->getOldAttributes(); }
    public function created() { $this->write('CREATE', [], $this->owner->attributes); }
    public function changed($event) {
        $before = []; $after = [];
        foreach ($event->changedAttributes as $key => $old) { $before[$key] = $old; $after[$key] = $this->owner->$key; }
        $this->write('UPDATE',$before,$after);
    }
    public function deleted() { $this->write('DELETE',$this->old,[]); }
    private function write($action,$old,$new) {
        if ($this->owner instanceof AuditLog) return;
        $sensitive = ['password_hash','auth_key','nik','no_kk','alamat_domisili','no_telepon','alasan_keputusan','catatan_pembina','isi_pesan'];
        foreach ($sensitive as $key) { if (array_key_exists($key,$old)) $old[$key]='[REDACTED]'; if (array_key_exists($key,$new)) $new[$key]='[REDACTED]'; }
        $user = Yii::$app->has('user') && !Yii::$app->user->isGuest ? Yii::$app->user->id : null;
        $request = Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request ? Yii::$app->request : null;
        Yii::$app->db->createCommand()->insert('audit_log',[
            'jamaah_id'=>$user,'action_name'=>$action,'module_name'=>$this->owner::tableName(),
            'ip_address'=>$request ? $request->userIP : null,'user_agent'=>$request ? substr($request->userAgent ?? '',0,800) : 'CLI',
            'old_values'=>json_encode($old,JSON_UNESCAPED_UNICODE),'new_values'=>json_encode($new,JSON_UNESCAPED_UNICODE),
        ])->execute();
    }
}
