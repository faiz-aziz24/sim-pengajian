<?php
namespace backend\controllers;
use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use common\models\Jamaah;
use common\services\ScopeAccess;
class SiteController extends Controller
{
    public function actions(){return ['error'=>['class'=>\yii\web\ErrorAction::class]];}
    public function behaviors(){return ['verbs'=>['class'=>VerbFilter::class,'actions'=>['logout'=>['post'],'switch-role'=>['post'],'taaruf-consent'=>['post']]]];}
    public function actionIndex()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }
        $roles = ScopeAccess::rolesInScope();
        if (count($roles) > 1) {
            return $this->redirect(['dashboard/index']);
        }
        $routes = [
            'SEKRETARIS' => 'sekretaris/index', 'KURIKULUM' => 'kurikulum/index',
            'PRESENSI' => 'presensi/index', 'KEUANGAN' => 'keuangan/index', 'PERNIKAHAN_TAARUF' => 'taaruf/index',
        ];
        return $this->redirect([$routes[$roles[0]->role_type] ?? 'dashboard/index']);
    }
    public function actionLogin(){
        if(!Yii::$app->user->isGuest)return $this->redirect(['site/index']);
        $error=null;
        if(Yii::$app->request->isPost){
            $username=trim((string)Yii::$app->request->post('username'));$password=(string)Yii::$app->request->post('password');
            $account=Jamaah::findByUsername($username);
            if($account && $account->validatePassword($password) && Yii::$app->user->login($account,0)) {
                Yii::$app->session->regenerateID(true);return $this->redirect(['site/index']);
            }
            $error='Username atau kata sandi tidak valid.';
        }
        $this->layout='login';return $this->render('login',['error'=>$error]);
    }
    public function actionLogout(){Yii::$app->user->logout();return $this->redirect(['site/login']);}
    public function actionPrivacy(){
        if(Yii::$app->user->isGuest)return $this->redirect(['site/login']);
        return $this->render('privacy',['account'=>Yii::$app->user->identity]);
    }
    public function actionTaarufConsent(){
        if(Yii::$app->user->isGuest)throw new \yii\web\ForbiddenHttpException();
        $j=Jamaah::findOne(Yii::$app->user->id);
        $agreed=Yii::$app->request->post('consent')==='1';
        if($agreed && (!$j->tanggal_lahir || strtotime($j->tanggal_lahir)>strtotime('-18 years')))
            throw new \yii\web\ForbiddenHttpException('Persetujuan hanya dapat diberikan oleh orang dewasa.');
        $j->is_ready_taaruf=$agreed?1:0;
        $j->taaruf_consent_at=$agreed?date('Y-m-d H:i:s'):null;
        if(!$j->save(false,['is_ready_taaruf','taaruf_consent_at']))
            throw new \RuntimeException('Tidak dapat menyimpan persetujuan.');
        Yii::$app->session->setFlash('success',$agreed?'Persetujuan tercatat.':'Persetujuan dicabut; rekomendasi baru dinonaktifkan.');
        return $this->redirect(['site/privacy']);
    }
    public function actionSwitchRole(){
        if(Yii::$app->user->isGuest)throw new \yii\web\ForbiddenHttpException();
        ScopeAccess::selectRole(Yii::$app->request->post('role_id'));return $this->redirect(['site/index']);
    }
}
