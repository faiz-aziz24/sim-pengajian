<?php
namespace console\controllers;
use yii\console\Controller;
use Yii;
use common\models\NotificationLog;
use common\services\WaGatewayService;
class WaQueueController extends Controller
{
    /** Run with flock via cron: php yii wa-queue/run --limit=50 */
    public $limit=50;
    public function options($actionID){return array_merge(parent::options($actionID),['limit']);}
    public function actionRun(){
        // Recovery for workers killed after claiming a job.
        Yii::$app->db->createCommand()->update('notification_log', ['status_kirim'=>'PENDING'],
            ['and',['status_kirim'=>'SENDING'],['<','next_retry_at',date('Y-m-d H:i:s')]])->execute();
        $items=NotificationLog::find()->where(['status_kirim'=>'PENDING'])
            ->andWhere(['<','attempts',5])
            ->andWhere(['or',['next_retry_at'=>null],['<=','next_retry_at',date('Y-m-d H:i:s')]])
            ->orderBy(['id'=>SORT_ASC])->limit(min(500,max(1,(int)$this->limit)))->all();
        foreach($items as $item){
            // Claim atomically to prevent double processing from concurrent workers.
            $affected=Yii::$app->db->createCommand()->update('notification_log',
                ['status_kirim'=>'SENDING','attempts'=>new \yii\db\Expression('attempts + 1'),'next_retry_at'=>date('Y-m-d H:i:s',time()+120)],['id'=>$item->id,'status_kirim'=>'PENDING'])->execute();
            if(!$affected)continue;
            try{$response=WaGatewayService::deliver($item);
                Yii::$app->db->createCommand()->update('notification_log',['status_kirim'=>'SENT','response_gateway'=>$response],['id'=>$item->id])->execute();
                $this->stdout("sent: {$item->id}\n");
            }catch(\Throwable $e){
                $attempt=$item->attempts+1;$delay=min(3600,60*(2**$attempt));
                Yii::$app->db->createCommand()->update('notification_log',[
                    'status_kirim'=>$attempt>=5?'FAILED':'PENDING',
                    'response_gateway'=>substr($e->getMessage(),0,500),
                    'next_retry_at'=>date('Y-m-d H:i:s',time()+$delay),
                ],['id'=>$item->id])->execute();
                $this->stderr("failed: {$item->id}\n");
            }
        }
        return 0;
    }
}
