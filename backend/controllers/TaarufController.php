<?php

namespace backend\controllers;

use common\models\{Jamaah, ProsesTaaruf};
use common\services\{ScopeAccess, TaarufService, TerritoryDirectory};
use Yii;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, NotFoundHttpException};

class TaarufController extends BaseController
{
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        ScopeAccess::requireRole('PERNIKAHAN_TAARUF');
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return true;
    }

    public function actionIndex()
    {
        $male = TaarufService::candidates('L');
        $female = TaarufService::candidates('P');
        $query = ProsesTaaruf::find()->orderBy(['id' => SORT_DESC]);
        ScopeAccess::filter($query, 'proses_taaruf');
        return $this->render('index', ['male' => $male, 'female' => $female, 'cases' => $query->limit(50)->all()]);
    }

    public function actionCandidateOptions($gender, $term = '', $offset = 0, $pasangan = '')
    {
        $offset = filter_var($offset, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!in_array($gender, ['L', 'P'], true) || !is_string($term) || mb_strlen($term) > 100 || $offset === false
            || ($pasangan !== '' && !TerritoryDirectory::isId($pasangan))) {
            throw new BadRequestHttpException('Parameter pencarian calon tidak valid.');
        }
        return $this->asJson(TaarufService::options($gender, trim($term), $offset, $pasangan === '' ? null : (string) $pasangan));
    }

    public function actionCreate()
    {
        $this->onlyPost();
        $request = Yii::$app->request;
        $maleId = $request->post('pria_jamaah_id');
        $femaleId = $request->post('wanita_jamaah_id');
        if (!TerritoryDirectory::isId($maleId) || !TerritoryDirectory::isId($femaleId)) {
            throw new BadRequestHttpException('Pilih calon pria dan wanita.');
        }
        $male = ScopeAccess::requireJamaah($maleId);
        $female = ScopeAccess::requireJamaah($femaleId);
        if ($male->jenis_kelamin !== 'L' || $female->jenis_kelamin !== 'P') {
            throw new BadRequestHttpException('Pasangan tidak valid.');
        }

        [$model, $saved] = Yii::$app->db->transaction(function () use ($male, $female) {
            $ids = [$male->id, $female->id];
            sort($ids, SORT_NUMERIC);
            $people = [];
            foreach ($ids as $id) {
                $people[$id] = Jamaah::findForUpdate($id) ?? throw new NotFoundHttpException('Calon sudah tidak tersedia.');
            }

            $pria = $people[$male->id];
            $wanita = $people[$female->id];
            if ($pria->jenis_kelamin !== 'L' || $wanita->jenis_kelamin !== 'P') {
                throw new BadRequestHttpException('Pasangan tidak valid.');
            }
            if ($pria->keluarga_id !== null && (string) $pria->keluarga_id === (string) $wanita->keluarga_id) {
                throw new BadRequestHttpException('Calon pria dan wanita tidak boleh berasal dari KK yang sama.');
            }

            $maleScore = TaarufService::candidate($pria);
            $femaleScore = TaarufService::candidate($wanita);
            if (!$maleScore || !$femaleScore) {
                throw new ForbiddenHttpException('Kandidat harus memiliki foto aktif, persetujuan, dan kriteria pribadi yang lengkap.');
            }
            if (!TaarufService::compatible($maleScore, $femaleScore)) {
                throw new ForbiddenHttpException('Kriteria kedua pihak tidak saling terpenuhi.');
            }

            $model = new ProsesTaaruf();
            $model->pria_jamaah_id = $pria->id;
            $model->wanita_jamaah_id = $wanita->id;
            foreach (['presensi', 'materi', 'shodaqoh'] as $name) {
                $model->{'score_' . $name . '_pria'} = $maleScore['score_' . $name];
                $model->{'score_' . $name . '_wanita'} = $femaleScore['score_' . $name];
            }
            $model->status_proses = 'REKOMENDASI';
            $model->tanggal_mulai = date('Y-m-d');
            return [$model, $model->save()];
        });
        if (!$saved) {
            Yii::$app->session->setFlash('danger', $model->hasErrors() ? json_encode($model->errors) : 'Rekomendasi gagal disimpan.');
            return $this->redirect(['taaruf/index']);
        }
        return $this->ok('Rekomendasi pribadi berhasil dibuat.', ['taaruf/index']);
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
