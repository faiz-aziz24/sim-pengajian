<?php
namespace backend\controllers;
use Yii;
use common\services\ScopeAccess;
use common\models\{TargetMateri,CapaianMateriIndividu,Jamaah};
class KurikulumController extends BaseController
{
    public function beforeAction($a){if(!parent::beforeAction($a))return false;ScopeAccess::requireRole('KURIKULUM');return true;}
    public function actionIndex(){
        $target=TargetMateri::find()->orderBy(['id'=>SORT_DESC]);ScopeAccess::filter($target,'target_materi');
        $c=CapaianMateriIndividu::find()->orderBy(['id'=>SORT_DESC]);ScopeAccess::filter($c,'capaian_materi_individu');
        $people=Jamaah::find()->orderBy('nama_lengkap');ScopeAccess::filter($people,'jamaah');
        return $this->render('index',['target'=>$target->limit(100)->all(),'entries'=>$c->limit(100)->all(),'people'=>$people->limit(500)->all(),'role'=>ScopeAccess::currentRole()]);
    }
    public function actionTarget(){ $this->onlyPost();$role=ScopeAccess::currentRole();if(!in_array($role->scope_level,['DAERAH','GLOBAL'],true))throw new \yii\web\ForbiddenHttpException('Target ditetapkan oleh pengurus Daerah.');
        $m=new TargetMateri();foreach(['daerah_id','kategori','judul_materi','deskripsi','satuan_target','total_volume','target_deadline'] as $f)$m->$f=Yii::$app->request->post($f) ?: null;
        ScopeAccess::requireTerritory(null,null,$m->daerah_id);
        if(!$m->save())Yii::$app->session->setFlash('danger',json_encode($m->errors));else Yii::$app->session->setFlash('success','Target kurikulum ditambahkan.');
        return $this->redirect(['kurikulum/index']);
    }
    public function actionCapaian(){ $this->onlyPost();$p=Yii::$app->request->post();
        ScopeAccess::requireJamaah($p['jamaah_id']??0);ScopeAccess::requireRecord(TargetMateri::findOne($p['target_materi_id']??0));
        $m=new CapaianMateriIndividu();foreach(['jamaah_id','target_materi_id','volume_tercapai','sumber_capaian','tanggal_pencapaian','keterangan','jadwal_id'] as $f)if(array_key_exists($f,$p))$m->$f=$p[$f] ?: null;
        if(!$m->save())Yii::$app->session->setFlash('danger',json_encode($m->errors));else Yii::$app->session->setFlash('success','Capaian berhasil diajukan untuk verifikasi.');
        return $this->redirect(['kurikulum/index']);
    }
    public function actionVerify($id){$this->onlyPost();$role=ScopeAccess::currentRole();if(!in_array($role->scope_level,['DESA','DAERAH','GLOBAL'],true))throw new \yii\web\ForbiddenHttpException('Verifikasi memerlukan Sekretariat Kurikulum Desa/Daerah.');
        $m=ScopeAccess::requireRecord(CapaianMateriIndividu::findOne($id));if($m->verified_by_jamaah_id)throw new \yii\web\BadRequestHttpException('Sudah diverifikasi.');
        $m->verified_by_jamaah_id=Yii::$app->user->id;$m->save(false,['verified_by_jamaah_id']);return $this->ok('Capaian materi diverifikasi.',['kurikulum/index']);
    }
}
