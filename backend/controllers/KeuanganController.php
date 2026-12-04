<?php
namespace backend\controllers;
use Yii;
use yii\web\UploadedFile;
use yii\web\BadRequestHttpException;
use common\services\{ScopeAccess,InfaqRoutingService};
use common\models\{PosInfaq,Jamaah,TransaksiInfaqJamaah,PenyaluranInfaqBerjenjang,PengeluaranInfaq};
class KeuanganController extends BaseController
{
    public function beforeAction($a){if(!parent::beforeAction($a))return false;ScopeAccess::requireRole('KEUANGAN');return true;}
    public function actionIndex(){
        $positions=PosInfaq::find()->where(['is_active'=>1]);ScopeAccess::filter($positions,'pos_infaq');
        $people=Jamaah::find()->orderBy('nama_lengkap');ScopeAccess::filter($people,'jamaah');
        $t=TransaksiInfaqJamaah::find()->orderBy(['id'=>SORT_DESC]);ScopeAccess::filter($t,'transaksi_infaq_jamaah');
        $r=PenyaluranInfaqBerjenjang::find()->orderBy(['id'=>SORT_DESC]);ScopeAccess::filter($r,'penyaluran_infaq_berjenjang');
        $ex=PengeluaranInfaq::find()->orderBy(['id'=>SORT_DESC]);ScopeAccess::filter($ex,'pengeluaran_infaq');
        return $this->render('index',['positions'=>$positions->all(),'people'=>$people->limit(500)->all(),'transactions'=>$t->limit(100)->all(),'routes'=>$r->limit(100)->all(),'expenses'=>$ex->limit(100)->all(),'role'=>ScopeAccess::currentRole()]);
    }
    public function actionReceive(){ $this->onlyPost();try{
        $p=Yii::$app->request->post();InfaqRoutingService::receive($p['jamaah_id']??0,$p['pos_infaq_id']??0,$p['nominal']??0,$p['periode_bulan']??null,$p['keterangan']??null,$p['client_reference']??null);
        return $this->ok('Pemasukan diterima dan jalur penyaluran dibuat.',['keuangan/index']);
    }catch(\Throwable $e){return $this->handle($e,['keuangan/index']);}}
    public function actionHandover($id){$this->onlyPost();try{InfaqRoutingService::handover($id,Yii::$app->request->post('action_type')==='receive');return $this->ok('Status penyaluran diperbarui.',['keuangan/index']);}catch(\Throwable $e){return $this->handle($e,['keuangan/index']);}}
    public function actionExpense(){ $this->onlyPost();
        $upload=UploadedFile::getInstanceByName('bukti_nota');
        if(!$upload || $upload->size>5*1024*1024)throw new BadRequestHttpException('Bukti nota diperlukan (maksimum 5 MB).');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($upload->tempName);
        $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
        if(!isset($allowed[$mime]))throw new BadRequestHttpException('Hanya PDF, JPG, PNG.');
        $folder=Yii::getAlias('@backend/runtime/private-nota');if(!is_dir($folder) && !mkdir($folder,0700,true))throw new \RuntimeException('Folder upload tidak dapat dibuat.');
        $filename=bin2hex(random_bytes(24)).'.'.$allowed[$mime];$path=$folder.'/'.$filename;
        if(!$upload->saveAs($path))throw new \RuntimeException('Upload gagal.');chmod($path,0600);
        try{InfaqRoutingService::expense(Yii::$app->request->post(),$filename);return $this->ok('Pengeluaran tercatat dengan lampiran nota.',['keuangan/index']);}
        catch(\Throwable $e){@unlink($path);return $this->handle($e,['keuangan/index']);}
    }
    public function actionNota($id){
        $expense=ScopeAccess::requireRecord(PengeluaranInfaq::findOne($id));
        $basename=basename((string)$expense->bukti_nota_path);
        if(!preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/',$basename))throw new \yii\web\NotFoundHttpException();
        $path=Yii::getAlias('@backend/runtime/private-nota').'/'.$basename;
        if(!is_file($path))throw new \yii\web\NotFoundHttpException();
        return Yii::$app->response->sendFile($path,$basename,['inline'=>false,'mimeType'=>mime_content_type($path)]);
    }
}
