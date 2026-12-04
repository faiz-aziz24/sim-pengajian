<?php
namespace backend\controllers;
use Yii;
use common\services\{ScopeAccess,TaarufService};
use common\models\{Jamaah,ProsesTaaruf,KriteriaTaaruf};
class TaarufController extends BaseController
{
    public function beforeAction($a){if(!parent::beforeAction($a))return false;ScopeAccess::requireRole('PERNIKAHAN_TAARUF');return true;}
    public function actionIndex(){
        $male=TaarufService::candidates('L');$female=TaarufService::candidates('P');
        $q=ProsesTaaruf::find()->orderBy(['id'=>SORT_DESC]);ScopeAccess::filter($q,'proses_taaruf');
        return $this->render('index',['male'=>$male,'female'=>$female,'cases'=>$q->limit(50)->all()]);
    }
    public function actionCreate(){ $this->onlyPost();$male=ScopeAccess::requireJamaah(Yii::$app->request->post('pria_jamaah_id'));
        $female=ScopeAccess::requireJamaah(Yii::$app->request->post('wanita_jamaah_id'));
        foreach([$male,$female] as $j){
            if(!$j->is_ready_taaruf || !$j->taaruf_consent_at || !$j->is_active || $j->status_pernikahan!=='BELUM_MENIKAH' || $j->status_jamaah!=='AKTIF' || !$j->tanggal_lahir || strtotime($j->tanggal_lahir)>strtotime('-18 years'))
                throw new \yii\web\ForbiddenHttpException('Kandidat tidak memenuhi persyaratan persetujuan dan usia dewasa.');
        }
        if($male->jenis_kelamin!=='L'||$female->jenis_kelamin!=='P'||($male->keluarga_id && $male->keluarga_id==$female->keluarga_id))throw new \yii\web\BadRequestHttpException('Pasangan tidak valid.');
        $males=[];foreach(TaarufService::candidates('L',100) as $r)$males[$r['id']]=$r;
        $females=[];foreach(TaarufService::candidates('P',100) as $r)$females[$r['id']]=$r;
        if(!isset($males[$male->id],$females[$female->id]))throw new \yii\web\ForbiddenHttpException('Kandidat tidak tersedia untuk cakupan wilayah saat ini.');
        if(!TaarufService::compatible($male,$female,$males[$male->id],$females[$female->id]))
            throw new \yii\web\ForbiddenHttpException('Kriteria kedua pihak tidak saling terpenuhi.');
        $m=new ProsesTaaruf();$m->pria_jamaah_id=$male->id;$m->wanita_jamaah_id=$female->id;
        foreach(['presensi','materi','shodaqoh'] as $name){$field='score_'.$name.'_pria';$m->$field=$males[$male->id]['score_'.$name];$field='score_'.$name.'_wanita';$m->$field=$females[$female->id]['score_'.$name];}
        $m->status_proses='REKOMENDASI';$m->tanggal_mulai=date('Y-m-d');
        if(!$m->save())Yii::$app->session->setFlash('danger',json_encode($m->errors));else Yii::$app->session->setFlash('success','Rekomendasi pribadi berhasil dibuat.');
        return $this->redirect(['taaruf/index']);
    }
    public function actionCriteria()
    {
        $this->onlyPost();$id=(int)Yii::$app->request->post('jamaah_id');
        $j=ScopeAccess::requireJamaah($id);
        if(!$j->is_ready_taaruf || !$j->taaruf_consent_at)throw new \yii\web\ForbiddenHttpException('Hanya jamaah yang menyetujui proses taaruf.' );
        $m=KriteriaTaaruf::findOne(['jamaah_id'=>$id]) ?: new KriteriaTaaruf();
        $m->jamaah_id=$id;
        foreach(['min_usia','max_usia','min_presensi_pct','min_materi_pct','catatan_kriteria'] as $f)if(Yii::$app->request->post($f)!==null)$m->$f=Yii::$app->request->post($f);
        if($m->min_usia<18 || $m->max_usia>$m->min_usia+70 || $m->min_usia>$m->max_usia ||
            $m->min_presensi_pct<0 || $m->min_presensi_pct>100 || $m->min_materi_pct<0 || $m->min_materi_pct>100)
            throw new \yii\web\BadRequestHttpException('Rentang kriteria tidak valid.');
        if(!$m->save())Yii::$app->session->setFlash('danger',json_encode($m->errors));
        else Yii::$app->session->setFlash('success','Kriteria pribadi diperbarui.');
        return $this->redirect(['taaruf/index']);
    }
    public function actionStatus($id){$this->onlyPost();$model=ScopeAccess::requireRecord(ProsesTaaruf::findOne($id));
        $newStatus=Yii::$app->request->post('status_proses');
        $transitions=['REKOMENDASI'=>['PENGAJUAN','BATAL'], 'PENGAJUAN'=>['PROSES_TAARUF','BATAL'],
            'PROSES_TAARUF'=>['DISETUJUI','BATAL'], 'DISETUJUI'=>[], 'BATAL'=>[]];
        if(!in_array($newStatus,$transitions[$model->status_proses]??[],true))
            throw new \yii\web\BadRequestHttpException('Transisi status tidak diperbolehkan.');
        $model->status_proses=$newStatus;$model->catatan_pembina=Yii::$app->request->post('catatan_pembina');
        if(in_array($newStatus,['DISETUJUI','BATAL'],true)){
            $decision=Yii::$app->request->post('pihak_pengambil_keputusan');
            if(!in_array($decision,['PRIA','WANITA','PEMBINA','KELUARGA_PRIA','KELUARGA_WANITA'],true))
                throw new \yii\web\BadRequestHttpException('Pihak keputusan harus diisi.');
            $model->pihak_pengambil_keputusan=$decision;
            $model->alasan_keputusan=Yii::$app->request->post('alasan_keputusan');
            $model->tanggal_selesai=date('Y-m-d');
        }
        if(!$model->save())Yii::$app->session->setFlash('danger',json_encode($model->errors));return $this->redirect(['taaruf/index']);
    }
}
