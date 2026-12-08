<?php

namespace backend\controllers;

use common\models\{Jamaah, ProsesTaaruf};
use common\services\{ScopeAccess, TaarufService, TerritoryDirectory};
use Yii;
use yii\data\Pagination;
use yii\db\Query;
use yii\validators\DateValidator;
use yii\web\{BadRequestHttpException, ConflictHttpException, ForbiddenHttpException, NotFoundHttpException};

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

    public function actionIndex($tab = 'calon')
    {
        if ($tab === 'timeline') {
            $query = $this->processes();
            $pagination = new Pagination(['totalCount' => (int) $query->count(), 'pageSize' => 20]);
            $cases = $query->with(['priaJamaah', 'wanitaJamaah'])->orderBy(['id' => SORT_DESC])
                ->offset($pagination->getOffset())->limit($pagination->getLimit())->all();
            return $this->render('index', compact('tab', 'cases', 'pagination'));
        }
        if ($tab !== 'calon') {
            throw new NotFoundHttpException('Bagian Ta’aruf tidak ditemukan.');
        }
        $male = TaarufService::candidatePage('L', '', 0, null);
        $female = TaarufService::candidatePage('P', '', 0, null);
        $candidates = TaarufService::candidatePage(null, '', 0, null);
        return $this->render('index', compact('tab', 'male', 'female', 'candidates'));
    }

    public function actionCandidateOptions($gender, $term = '', $offset = 0, $pasangan = '')
    {
        return $this->asJson(TaarufService::options(...$this->candidateParams($gender, $term, $offset, $pasangan, false)));
    }

    public function actionCandidateList($gender = null, $offset = 0, $pasangan = '')
    {
        $page = TaarufService::candidatePage(...$this->candidateParams($gender, '', $offset, $pasangan));
        return $this->asJson([
            'html' => $this->renderPartial('_candidate_rows', ['rows' => $page['rows']]),
            'nextOffset' => $page['nextOffset'],
        ]);
    }

    private function candidateParams($gender, $term, $offset, $pasangan, bool $allowCombined = true): array
    {
        $offset = filter_var($offset, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $validGender = in_array($gender, ['L', 'P'], true) || ($allowCombined && $gender === null && $pasangan === '');
        if (!$validGender || !is_string($term) || mb_strlen($term) > 100 || $offset === false
            || ($pasangan !== '' && !TerritoryDirectory::isId($pasangan))) {
            throw new BadRequestHttpException('Parameter pencarian calon tidak valid.');
        }
        return [$gender, trim($term), $offset, $pasangan === '' ? null : (string) $pasangan];
    }

    public function actionCandidateDetail($id)
    {
        [$person, $candidate] = $this->readyCandidate($id);
        $family = $person->keluarga;
        $members = $family ? ScopeAccess::filter($family->getAnggota(), 'jamaah')->andWhere(['<>', 'jamaah.id', $person->id])->all() : [];
        return $this->render('candidate-detail', compact('person', 'candidate', 'members'));
    }

    public function actionCandidateHistory($id)
    {
        [$person] = $this->readyCandidate($id);
        $query = $this->processes()->andWhere(['or',
            ['proses_taaruf.pria_jamaah_id' => $person->id], ['proses_taaruf.wanita_jamaah_id' => $person->id],
        ]);
        $pagination = new Pagination(['totalCount' => (int) $query->count(), 'pageSize' => 20]);
        $cases = $query->with(['priaJamaah', 'wanitaJamaah'])->orderBy(['id' => SORT_DESC])
            ->offset($pagination->getOffset())->limit($pagination->getLimit())->all();
        $cancelled = array_column(array_filter($cases, static fn (ProsesTaaruf $case) => $case->status_proses === 'BATAL'), 'id');
        $cancellations = $this->processEvents()->andWhere(['r.proses_id' => $cancelled, 'r.status_ke' => 'BATAL'])
            ->orderBy(['r.id' => SORT_ASC])->indexBy('proses_id')->all();
        return $this->render('candidate-history', compact('person', 'cases', 'cancellations', 'pagination'));
    }

    private function readyCandidate($id): array
    {
        $person = TerritoryDirectory::isId($id) ? Jamaah::findOne((string) $id) : null;
        $candidate = $person ? TaarufService::candidate($person) : null;
        if (!$candidate) {
            throw new NotFoundHttpException('Calon Ta’aruf tidak tersedia.');
        }
        return [$person, $candidate];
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
            $people = $this->lockParticipants($ids);
            $pria = $people[$male->id];
            $wanita = $people[$female->id];
            if ($pria->jenis_kelamin !== 'L' || $wanita->jenis_kelamin !== 'P') {
                throw new BadRequestHttpException('Pasangan tidak valid.');
            }
            if ($pria->keluarga_id !== null && (string) $pria->keluarga_id === (string) $wanita->keluarga_id) {
                throw new BadRequestHttpException('Calon pria dan wanita tidak boleh berasal dari KK yang sama.');
            }
            if (TaarufService::hasProcessInStatuses($ids)) {
                throw new ConflictHttpException('Salah satu calon sudah tercatat dalam rekomendasi atau proses Ta’aruf lain. Muat ulang daftar calon.');
            }

            $maleScore = TaarufService::candidate($pria);
            $femaleScore = TaarufService::candidate($wanita);
            if (!$maleScore || !$femaleScore) {
                throw new ForbiddenHttpException('Kandidat harus memiliki foto aktif, persetujuan, dan kriteria pribadi yang lengkap.');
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
            $saved = $model->save();
            if ($saved) {
                $this->recordStatus($model, null, null);
            }
            return [$model, $saved];
        });
        if (!$saved) {
            Yii::$app->session->setFlash('danger', $model->hasErrors() ? json_encode($model->errors) : 'Rekomendasi gagal disimpan.');
            return $this->redirect(['taaruf/index']);
        }
        return $this->ok('Rekomendasi pribadi berhasil dibuat.', ['taaruf/view', 'id' => $model->id]);
    }

    public function actionView($id)
    {
        $model = $this->process($id);
        $history = $this->processEvents()->where(['r.proses_id' => $model->id])->orderBy(['r.id' => SORT_ASC])->all();
        return $this->render('view', compact('model', 'history'));
    }

    public function actionStatus($id)
    {
        $this->onlyPost();
        $case = $this->process($id);
        $request = Yii::$app->request;
        $newStatus = $request->post('status_proses');
        $expected = $request->post('status_awal');
        $note = $this->optionalText($request->post('catatan_pembina'));
        $reason = $this->optionalText($request->post('alasan_keputusan'));
        $decision = $request->post('pihak_pengambil_keputusan');
        $weddingDate = $request->post('tanggal_akad');
        $isDecision = in_array($newStatus, ['DISETUJUI', 'BATAL'], true);

        Yii::$app->db->transaction(function () use ($case, $id, $newStatus, $expected, $note, $reason, $decision, $isDecision, $weddingDate) {
            $participants = $newStatus === 'MENIKAH' ? $this->lockParticipants([$case->pria_jamaah_id, $case->wanita_jamaah_id]) : [];
            $model = ProsesTaaruf::findBySql('SELECT * FROM {{proses_taaruf}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
            if (!$model || !$this->processes()->andWhere(['proses_taaruf.id' => $id])->exists()) {
                throw new NotFoundHttpException('Proses Ta’aruf tidak ditemukan.');
            }
            $previous = $model->status_proses;
            if ($expected !== null && $expected !== $previous) {
                throw new ConflictHttpException('Tahap proses sudah berubah. Buka kembali detail untuk melanjutkan.');
            }
            if (!is_string($newStatus) || !isset(ProsesTaaruf::TRANSITIONS[$previous][$newStatus])) {
                throw new BadRequestHttpException('Perpindahan tahap tidak diperbolehkan.');
            }
            $model->status_proses = $newStatus;
            if ($note !== null) {
                $model->catatan_pembina = $note;
            }
            if ($isDecision) {
                if (!is_string($decision) || !isset(ProsesTaaruf::DECIDERS[$decision]) || $reason === null) {
                    throw new BadRequestHttpException('Isi pihak pengambil keputusan dan alasan keputusan.');
                }
                $model->pihak_pengambil_keputusan = $decision;
                $model->alasan_keputusan = $reason;
                $model->tanggal_selesai = $newStatus === 'BATAL' ? date('Y-m-d') : null;
            }
            if ($newStatus === 'MENIKAH') {
                $this->recordWedding($model, $participants, $weddingDate);
            }
            if (!$model->save()) {
                throw new BadRequestHttpException('Perubahan tahap gagal disimpan.');
            }
            $this->recordStatus($model, $previous, $note);
        });

        $message = $newStatus === 'MENIKAH' ? 'Tanggal akad dan status pernikahan kedua jamaah sudah dicatat.' : 'Tahap Ta’aruf diperbarui.';
        return $this->ok($message, ['taaruf/view', 'id' => $id]);
    }

    private function lockParticipants(array $ids): array
    {
        sort($ids, SORT_REGULAR);
        $people = [];
        foreach ($ids as $id) {
            $people[$id] = Jamaah::findForUpdate($id) ?? throw new NotFoundHttpException('Calon sudah tidak tersedia.');
        }
        return $people;
    }

    private function recordWedding(ProsesTaaruf $model, array $participants, $date): void
    {
        $validator = new DateValidator(['format' => 'php:Y-m-d', 'strictDateFormat' => true]);
        if (!is_string($date) || !$validator->validate($date) || $date > date('Y-m-d')
            || ($model->tanggal_mulai && $date < $model->tanggal_mulai)) {
            throw new BadRequestHttpException('Tanggal akad harus valid, pada atau setelah tanggal mulai proses, dan paling lambat hari ini.');
        }
        if (TaarufService::hasProcessInStatuses(array_keys($participants), ['MENIKAH'])) {
            throw new ConflictHttpException('Salah satu jamaah sudah memiliki catatan akad pada proses Ta’aruf lain.');
        }

        $model->tanggal_akad = $date;
        $model->tanggal_selesai = $date;
        foreach ($participants as $person) {
            $person->status_pernikahan = 'MENIKAH';
            $person->is_ready_taaruf = 0;
            if (!$person->save(false, ['status_pernikahan', 'is_ready_taaruf'])) {
                throw new BadRequestHttpException('Status pernikahan jamaah gagal diperbarui.');
            }
        }
    }

    private function processEvents(): Query
    {
        return (new Query())->from(['r' => 'riwayat_proses_taaruf'])
            ->leftJoin(['j' => 'jamaah'], 'j.id = r.aktor_jamaah_id')
            ->select(['r.proses_id', 'r.status_dari', 'r.status_ke', 'r.catatan', 'r.dicatat_at',
                'r.pihak_pengambil_keputusan', 'r.alasan_keputusan', 'aktor' => 'j.nama_lengkap']);
    }

    private function recordStatus(ProsesTaaruf $model, ?string $previous, ?string $note): void
    {
        $isDecision = in_array($model->status_proses, ['DISETUJUI', 'BATAL'], true);
        Yii::$app->db->createCommand()->insert('riwayat_proses_taaruf', [
            'proses_id' => $model->id, 'aktor_jamaah_id' => Yii::$app->user->id,
            'status_dari' => $previous, 'status_ke' => $model->status_proses,
            'pihak_pengambil_keputusan' => $isDecision ? $model->pihak_pengambil_keputusan : null,
            'alasan_keputusan' => $isDecision ? $model->alasan_keputusan : null,
            'catatan' => $note, 'dicatat_at' => date('Y-m-d H:i:s'),
        ])->execute();
    }

    private function processes(): \yii\db\ActiveQuery
    {
        $query = ScopeAccess::filter(ProsesTaaruf::find(), 'proses_taaruf');
        $women = ScopeAccess::filter(Jamaah::find(), 'jamaah')->select('jamaah.id');
        return $query->andWhere(['proses_taaruf.wanita_jamaah_id' => $women]);
    }

    private function process($id): ProsesTaaruf
    {
        $model = TerritoryDirectory::isId($id) ? $this->processes()->andWhere(['proses_taaruf.id' => $id])->one() : null;
        return $model ?? throw new NotFoundHttpException('Proses Ta’aruf tidak ditemukan.');
    }

    private function optionalText($value): ?string
    {
        if ($value !== null && (!is_string($value) || strlen($value) > 65535)) {
            throw new BadRequestHttpException('Catatan atau alasan keputusan terlalu panjang atau tidak valid.');
        }
        return $value === null || trim($value) === '' ? null : trim($value);
    }
}
