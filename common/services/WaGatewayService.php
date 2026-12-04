<?php
namespace common\services;
use Yii;
use common\models\NotificationLog;
class WaGatewayService
{
    /** Do NOT use HTTP within database business transactions; enqueue only. */
    public static function enqueue($jamaahId,$type,$phone,$message,$dedupKey)
    {
        $number=preg_replace('/[^0-9]/','',$phone);
        if (substr($number,0,1)==='0') $number='62'.substr($number,1);
        if (!preg_match('/^\d{10,15}$/',$number)) return null;
        $exists=NotificationLog::findOne(['dedup_key'=>$dedupKey]);
        if ($exists) return $exists;
        $log=new NotificationLog([
            'jamaah_id'=>$jamaahId,'jenis_notifikasi'=>$type,'nomor_tujuan'=>$number,
            'isi_pesan'=>$message,'status_kirim'=>'PENDING','dedup_key'=>$dedupKey
        ]);
        if (!$log->save()) throw new \RuntimeException(json_encode($log->errors));
        return $log;
    }
    public static function deliver(NotificationLog $item)
    {
        $config=Yii::$app->params['waGateway'] ?? [];
        $url=$config['url'] ?? ''; $token=$config['token'] ?? '';
        if (!$url || !$token || !preg_match('~^https://~',$url)) throw new \RuntimeException('WA Gateway HTTPS/token belum disetel.');
        $payload=json_encode(['number'=>$item->nomor_tujuan,'message'=>$item->isi_pesan],JSON_UNESCAPED_UNICODE);
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$token],
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $response=curl_exec($ch);$http=curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
        if ($response===false || $http < 200 || $http >= 300) throw new \RuntimeException('WA Gateway HTTP '.$http.' '.$error);
        return substr((string)$response,0,3000);
    }
}
