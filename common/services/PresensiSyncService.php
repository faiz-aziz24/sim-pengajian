<?php
namespace common\services;
use Yii;
use common\models\{PresensiJamaah,JadwalPengajian};
use yii\base\UserException;
/** Idempotent create-only sync. One attendance per (jadwal_id, jamaah_id). */
class PresensiSyncService
{
    public static function record($jadwalId,$qrToken,$status='HADIR',$offlineEventId=null)
    {
        ScopeAccess::requireRole('PRESENSI');
        $jadwal=ScopeAccess::requireRecord(JadwalPengajian::findOne((int)$jadwalId));
        if($jadwal->status_kegiatan==='CANCELLED')throw new UserException('Jadwal dibatalkan.');
        $jamaahId=QrCardService::jamaahId($qrToken);ScopeAccess::requireJamaah($jamaahId);
        if(!in_array($status,['HADIR','IZIN','SAKIT','ALPA'],true))throw new UserException('Status tidak dikenal.');
        if($offlineEventId && !preg_match('/^[a-zA-Z0-9_-]{8,64}$/',$offlineEventId))throw new UserException('ID offline tidak valid.');
        $existing=PresensiJamaah::findOne(['jadwal_id'=>$jadwalId,'jamaah_id'=>$jamaahId]);
        if($existing)return ['status'=>'already-recorded','id'=>$existing->id];
        if($offlineEventId && ($existing=PresensiJamaah::findOne(['offline_event_id'=>$offlineEventId])))return ['status'=>'already-recorded','id'=>$existing->id];
        $p=new PresensiJamaah();$p->jadwal_id=$jadwalId;$p->jamaah_id=$jamaahId;$p->status_kehadiran=$status;
        $p->waktu_presensi=$status==='HADIR'?date('Y-m-d H:i:s'):null;
        $p->is_offline_sync=$offlineEventId?1:0;$p->offline_event_id=$offlineEventId;
        try {if(!$p->save())throw new UserException(json_encode($p->errors));}
        catch(\yii\db\IntegrityException $e){
            $existing=PresensiJamaah::findOne(['jadwal_id'=>$jadwalId,'jamaah_id'=>$jamaahId]);
            if($existing)return ['status'=>'already-recorded','id'=>$existing->id];
            throw $e;
        }
        return ['status'=>'created','id'=>$p->id];
    }
    public static function batch(array $events)
    {
        if(count($events)>100)throw new UserException('Maksimum 100 event per sinkronisasi.');
        $out=[];
        foreach($events as $idx=>$event){
            try{$out[]=['index'=>$idx]+self::record($event['jadwal_id']??0,$event['qr_token']??'',$event['status']??'HADIR',$event['event_id']??null);}
            catch(\Throwable $e){$out[]=['index'=>$idx,'status'=>'error','message'=>$e instanceof UserException || $e instanceof \yii\web\HttpException ? $e->getMessage():'Data presensi tidak valid.'];}
        }
        return $out;
    }
}
