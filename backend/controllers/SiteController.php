<?php
namespace backend\controllers;
use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use common\models\Jamaah;
use common\services\{FotoJamaahService, PpgAksesKelas, ScopeAccess};
use yii\base\UserException;
use yii\web\{ForbiddenHttpException, UploadedFile};
class SiteController extends Controller
{
    public function actions(){return ['error'=>['class'=>\yii\web\ErrorAction::class]];}
    public function behaviors(){return ['verbs'=>['class'=>VerbFilter::class,'actions'=>['logout'=>['post'],'switch-role'=>['post'],'taaruf-consent'=>['post'],'unggah-foto'=>['post']]]];}
    public function actionIndex()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }
        $assigned = ScopeAccess::assignedRoles(true);
        if (!$assigned) {
            return $this->redirect([PpgAksesKelas::hasAssignment() ? 'ppg-operasional/index' : 'site/privacy']);
        }
        $roles = ScopeAccess::rolesInScope($assigned);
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
    public function actionUnggahFoto()
    {
        if (Yii::$app->user->isGuest) {
            throw new ForbiddenHttpException();
        }
        $filename = null;
        try {
            $upload = UploadedFile::getInstanceByName('foto_profil');
            if (!$upload) {
                throw new UserException('Pilih foto yang ingin diunggah.');
            }
            $filename = FotoJamaahService::stage($upload);
            Yii::$app->db->transaction(function () use ($filename) {
                $account = Jamaah::findForUpdate(Yii::$app->user->id);
                if (!$account || !$account->is_active) {
                    throw new ForbiddenHttpException();
                }
                $account->foto_profil = $filename;
                if (!$account->save(false, ['foto_profil'])) {
                    throw new UserException('Foto profil tidak dapat diperbarui.');
                }
                FotoJamaahService::record($account, $filename);
            });
        } catch (\Throwable $exception) {
            FotoJamaahService::discard($filename);
            if (!$exception instanceof UserException || $exception instanceof ForbiddenHttpException) {
                throw $exception;
            }
            Yii::$app->session->setFlash('danger', $exception->getMessage());
            return $this->redirect(['site/privacy']);
        }
        Yii::$app->session->setFlash('success', 'Foto profil disimpan.');
        return $this->redirect(['site/privacy']);
    }

    public function actionTaarufConsent(){
        if(Yii::$app->user->isGuest)throw new \yii\web\ForbiddenHttpException();
        $j=Jamaah::findOne(Yii::$app->user->id);
        $agreed=Yii::$app->request->post('consent')==='1';
        if($agreed && (!$j->tanggal_lahir || strtotime($j->tanggal_lahir)>strtotime('-18 years')))
            throw new \yii\web\ForbiddenHttpException('Persetujuan hanya dapat diberikan oleh orang dewasa.');
        if ($agreed && !FotoJamaahService::hasCurrent($j)) {
            Yii::$app->session->setFlash('danger', 'Unggah foto profil aktif sebelum memberikan persetujuan Ta’aruf.');
            return $this->redirect(['site/privacy']);
        }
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
