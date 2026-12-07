<?php
namespace backend\controllers;
use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use common\models\{Jamaah, KriteriaTaaruf};
use common\services\{FotoJamaahService, PpgAksesKelas, QrCardService, ScopeAccess};
use yii\base\UserException;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, UploadedFile};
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

    public function actionQrSaya()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }
        $account = Yii::$app->user->identity;
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return $this->render('/laporan/kartu', [
            'j' => $account, 'qr' => QrCardService::imageDataUri($account->id), 'ownCard' => true,
        ]);
    }

    public function actionPrivacy()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }
        $account = Yii::$app->user->identity;
        $criteria = KriteriaTaaruf::findOne(['jamaah_id' => $account->id]) ?? new KriteriaTaaruf();
        return $this->render('privacy', compact('account', 'criteria'));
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

    public function actionTaarufConsent()
    {
        if (Yii::$app->user->isGuest) {
            throw new ForbiddenHttpException();
        }
        $request = Yii::$app->request;
        $decision = $request->post('consent');
        if (!in_array($decision, ['0', '1'], true)) {
            throw new BadRequestHttpException('Pilihan persetujuan tidak valid.');
        }
        $agreed = $decision === '1';

        try {
            [$account, $criteria] = Yii::$app->db->transaction(function () use ($request, $agreed) {
                $account = Jamaah::findForUpdate(Yii::$app->user->id);
                if (!$account || !$account->is_active) {
                    throw new ForbiddenHttpException();
                }
                $criteria = null;
                if ($agreed) {
                    if (!$account->tanggal_lahir || $account->tanggal_lahir > date('Y-m-d', strtotime('-18 years'))) {
                        throw new ForbiddenHttpException('Persetujuan hanya dapat diberikan oleh orang dewasa.');
                    }
                    if (!FotoJamaahService::hasCurrent($account)) {
                        throw new UserException('Unggah foto profil aktif sebelum memberikan persetujuan Ta’aruf.');
                    }
                    $criteria = KriteriaTaaruf::findOne(['jamaah_id' => $account->id]) ?? new KriteriaTaaruf(['jamaah_id' => $account->id]);
                    $fields = $request->post($criteria->formName(), []);
                    if (!is_array($fields)) {
                        throw new BadRequestHttpException('Format kriteria tidak valid.');
                    }
                    foreach (KriteriaTaaruf::INPUT_FIELDS as $field) {
                        $value = $fields[$field] ?? '';
                        if (!is_string($value)) {
                            throw new BadRequestHttpException('Format kriteria tidak valid.');
                        }
                        $criteria->$field = trim($value);
                    }
                    if (!$criteria->validate()) {
                        return [$account, $criteria];
                    }
                    if (!$criteria->save(false)) {
                        throw new UserException('Kriteria pribadi tidak dapat disimpan.');
                    }
                }

                $account->is_ready_taaruf = $agreed ? 1 : 0;
                $account->taaruf_consent_at = $agreed ? ($account->taaruf_consent_at ?? date('Y-m-d H:i:s')) : null;
                if (!$account->save(false, ['is_ready_taaruf', 'taaruf_consent_at'])) {
                    throw new UserException('Persetujuan tidak dapat disimpan.');
                }
                return [$account, $criteria];
            });
        } catch (UserException $error) {
            if ($error instanceof \yii\web\HttpException) {
                throw $error;
            }
            Yii::$app->session->setFlash('danger', $error->getMessage());
            return $this->redirect(['site/privacy']);
        }

        if ($criteria && $criteria->hasErrors()) {
            return $this->render('privacy', compact('account', 'criteria'));
        }
        Yii::$app->session->setFlash('success', $agreed
            ? 'Persetujuan dan kriteria Ta’aruf tersimpan.'
            : 'Persetujuan dicabut; rekomendasi baru dinonaktifkan.');
        return $this->redirect(['site/privacy']);
    }
    public function actionSwitchRole(){
        if(Yii::$app->user->isGuest)throw new \yii\web\ForbiddenHttpException();
        ScopeAccess::selectRole(Yii::$app->request->post('role_id'));return $this->redirect(['site/index']);
    }
}
