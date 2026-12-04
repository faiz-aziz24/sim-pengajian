<?php

namespace backend\controllers;

use backend\models\{JamaahOptions, ServerDataTable};
use common\models\{Jamaah, PengeluaranInfaq, PenyaluranInfaqBerjenjang, PosInfaq, TransaksiInfaqJamaah};
use common\services\{InfaqRoutingService, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\{ActiveQuery, Expression};
use yii\web\{ForbiddenHttpException, HttpException, NotFoundHttpException, Response, UploadedFile};

class KeuanganController extends BaseController
{
    private const TABLES = [
        'sodaqoh' => ['tanggal' => 'Waktu', 'jamaah' => 'Jamaah', 'pos' => 'Pos Infaq', 'nominal' => 'Nominal (Rp)',
            'periode' => 'Periode', 'keterangan' => 'Keterangan', 'status' => 'Status penyaluran'],
        'penyaluran' => ['waktu' => 'Waktu penerimaan', 'jamaah' => 'Jamaah', 'pos' => 'Pos Infaq',
            'asal' => 'Asal', 'tujuan' => 'Tujuan', 'nominal' => 'Nominal (Rp)', 'status' => 'Status'],
        'pengeluaran' => ['tanggal' => 'Tanggal', 'judul' => 'Judul', 'pos' => 'Pos Infaq', 'tingkat' => 'Tingkat kas',
            'wilayah' => 'Wilayah kas', 'nominal' => 'Nominal (Rp)', 'kategori' => 'Kategori', 'nota' => 'Bukti nota'],
    ];

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        ScopeAccess::requireRole('KEUANGAN');
        return true;
    }

    public function actionIndex()
    {
        return $this->redirect(['keuangan/sodaqoh']);
    }

    public function actionSodaqoh()
    {
        return $this->renderList('sodaqoh');
    }

    public function actionPengeluaran()
    {
        return $this->renderList('pengeluaran');
    }

    public function actionPenyaluran()
    {
        return $this->renderList('penyaluran');
    }

    private function renderList(string $section): string
    {
        $role = ScopeAccess::requireRole('KEUANGAN');
        return $this->render('index', [
            'section' => $section, 'columns' => self::TABLES[$section],
            'canRecord' => InfaqRoutingService::canRecord($role),
        ]);
    }

    public function actionData($section)
    {
        $role = ScopeAccess::requireRole('KEUANGAN');
        if ($section === 'sodaqoh') {
            $query = ScopeAccess::filter(TransaksiInfaqJamaah::find(), 'transaksi_infaq_jamaah');
            $query->leftJoin(['j' => 'jamaah'], 'j.id = transaksi_infaq_jamaah.jamaah_id')
                ->leftJoin(['p' => 'pos_infaq'], 'p.id = transaksi_infaq_jamaah.pos_infaq_id');
            $route = 'FROM {{penyaluran_infaq_berjenjang}} r WHERE r.transaksi_infaq_id = transaksi_infaq_jamaah.id';
            $select = [
                'id' => 'transaksi_infaq_jamaah.id', 'tanggal' => 'transaksi_infaq_jamaah.tanggal_transaksi',
                'jamaah' => 'j.nama_lengkap', 'pos' => 'p.nama_pos', 'nominal' => 'transaksi_infaq_jamaah.nominal',
                'periode' => 'transaksi_infaq_jamaah.periode_bulan', 'keterangan' => 'transaksi_infaq_jamaah.keterangan',
                'status' => new Expression("CASE
                    WHEN EXISTS (SELECT 1 $route AND (r.status_penyaluran <> 'PENDING' OR r.status_penyaluran IS NULL)) THEN 'Sudah diserahkan'
                    WHEN EXISTS (SELECT 1 $route) THEN 'Menunggu penyaluran'
                    ELSE 'Di kas Kelompok' END"),
            ];
        } elseif ($section === 'penyaluran') {
            $query = ScopeAccess::filter(PenyaluranInfaqBerjenjang::find(), 'penyaluran_infaq_berjenjang');
            $query->leftJoin(['t' => 'transaksi_infaq_jamaah'], 't.id = penyaluran_infaq_berjenjang.transaksi_infaq_id')
                ->leftJoin(['j' => 'jamaah'], 'j.id = t.jamaah_id')
                ->leftJoin(['p' => 'pos_infaq'], 'p.id = t.pos_infaq_id');
            $select = [
                'id' => 'penyaluran_infaq_berjenjang.id', 'waktu' => 't.tanggal_transaksi', 'jamaah' => 'j.nama_lengkap',
                'pos' => 'p.nama_pos', 'asal' => 'penyaluran_infaq_berjenjang.tingkat_asal', 'tujuan' => 'penyaluran_infaq_berjenjang.tingkat_tujuan',
                'nominal' => 'penyaluran_infaq_berjenjang.nominal', 'status' => 'penyaluran_infaq_berjenjang.status_penyaluran',
            ];
        } elseif ($section === 'pengeluaran') {
            $query = $this->expenses()->leftJoin(['p' => 'pos_infaq'], 'p.id = pengeluaran_infaq.pos_infaq_id')
                ->leftJoin(['k' => 'kelompok'], 'k.id = pengeluaran_infaq.kelompok_id')
                ->leftJoin(['d' => 'desa'], 'd.id = pengeluaran_infaq.desa_id')
                ->leftJoin(['a' => 'daerah'], 'a.id = pengeluaran_infaq.daerah_id');
            $select = [
                'id' => 'pengeluaran_infaq.id', 'tanggal' => 'pengeluaran_infaq.tanggal_pengeluaran',
                'judul' => 'pengeluaran_infaq.judul_pengeluaran', 'pos' => 'p.nama_pos',
                'tingkat' => 'pengeluaran_infaq.tingkat_wilayah',
                'wilayah' => new Expression("CASE pengeluaran_infaq.tingkat_wilayah
                    WHEN 'KELOMPOK' THEN k.nama_kelompok WHEN 'DESA' THEN d.nama_desa
                    WHEN 'DAERAH' THEN a.nama_daerah WHEN 'PUSAT' THEN 'Pusat' END"),
                'nominal' => 'pengeluaran_infaq.nominal', 'kategori' => 'pengeluaran_infaq.kategori_pengeluaran',
                'nota' => new Expression("CASE WHEN pengeluaran_infaq.bukti_nota_path <> '' THEN 'Tersedia' ELSE '—' END"),
            ];
        } else {
            throw new NotFoundHttpException('Daftar keuangan tidak ditemukan.');
        }

        $page = ServerDataTable::page($query->asArray(), $select);
        foreach ($page['data'] as &$row) {
            $row['actions'] = $this->renderPartial('_actions', compact('section', 'row', 'role'));
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionSodaqohForm($id = null)
    {
        $this->requireReceiptOperator();
        $receipt = $id === null ? null : ScopeAccess::requireRecord($this->findReceipt($id));
        $data = $this->formData([
            'jamaah_id' => $receipt?->jamaah_id, 'pos_infaq_id' => $receipt?->pos_infaq_id,
            'nominal' => $receipt?->nominal, 'periode_bulan' => $receipt?->periode_bulan,
            'keterangan' => $receipt?->keterangan, 'client_reference' => bin2hex(random_bytes(20)),
        ]);
        $error = null;
        if (Yii::$app->request->isPost) {
            try {
                if ($receipt) {
                    InfaqRoutingService::updateReceipt($receipt->id, $data);
                } else {
                    InfaqRoutingService::receive($data['jamaah_id'], $data['pos_infaq_id'], $data['nominal'],
                        $data['periode_bulan'], $data['keterangan'], $data['client_reference']);
                }
                return $this->ok('Catatan sodaqoh disimpan.', ['keuangan/sodaqoh']);
            } catch (UserException $exception) {
                $error = $this->financeError($exception);
            }
        }
        $locked = $receipt && InfaqRoutingService::hasHandover($receipt->id);
        if ($locked) {
            foreach (['jamaah_id', 'pos_infaq_id', 'nominal'] as $field) {
                $data[$field] = $receipt->$field;
            }
        }
        $jamaah = TerritoryDirectory::isId($data['jamaah_id'])
            ? ScopeAccess::filter(Jamaah::find(), 'jamaah')->andWhere(['jamaah.id' => $data['jamaah_id']])->one() : null;
        $positions = $this->positions($receipt?->pos_infaq_id);
        return $this->render('sodaqoh-form', compact('receipt', 'data', 'locked', 'jamaah', 'positions', 'error'));
    }

    public function actionJamaah()
    {
        $this->requireReceiptOperator();
        return $this->asJson(JamaahOptions::page(TerritoryDirectory::jamaah('GLOBAL', [])));
    }

    public function actionReceive()
    {
        $this->onlyPost();
        return $this->actionSodaqohForm();
    }

    public function actionSodaqohDelete($id)
    {
        $this->onlyPost();
        try {
            InfaqRoutingService::deleteReceipt($id);
            return $this->ok('Catatan sodaqoh dihapus.', ['keuangan/sodaqoh']);
        } catch (UserException $exception) {
            return $this->financeError($exception, ['keuangan/sodaqoh']);
        }
    }

    public function actionHandover($id)
    {
        $this->onlyPost();
        try {
            InfaqRoutingService::handover($id, Yii::$app->request->post('action_type') === 'receive');
            return $this->ok('Status penyaluran diperbarui.', ['keuangan/penyaluran']);
        } catch (UserException $exception) {
            return $this->financeError($exception, ['keuangan/penyaluran']);
        }
    }

    public function actionPengeluaranForm($id = null)
    {
        $modal = Yii::$app->request->get('modal') === '1';
        if ($modal) {
            Yii::$app->response->headers->set('Cache-Control', 'no-store');
        }
        $role = ScopeAccess::requireRole('KEUANGAN');
        $expense = $id === null ? null : $this->findExpense($id);
        $areas = InfaqRoutingService::expenseAreas($role, $expense);
        $data = $this->formData([
            'pos_infaq_id' => $expense?->pos_infaq_id, 'tingkat_wilayah' => $expense?->tingkat_wilayah ?? array_key_first($areas),
            'kategori_pengeluaran' => $expense?->kategori_pengeluaran, 'judul_pengeluaran' => $expense?->judul_pengeluaran,
            'rincian_penggunaan' => $expense?->rincian_penggunaan, 'tanggal_pengeluaran' => $expense?->tanggal_pengeluaran ?? date('Y-m-d'),
            'nominal' => $expense?->nominal,
        ]);
        $error = null;
        if (Yii::$app->request->isPost) {
            $nota = null;
            try {
                $nota = $this->uploadNota();
                if ($expense) {
                    InfaqRoutingService::updateExpense($expense->id, $data, $nota);
                } else {
                    InfaqRoutingService::expense($data, $nota);
                }
            } catch (\Throwable $exception) {
                if ($nota !== null) {
                    unlink($this->notaPath($nota));
                }
                if (!$exception instanceof UserException) {
                    throw $exception;
                }
                $error = $this->financeError($exception);
            }
            if ($error === null) {
                $message = 'Pengeluaran kas disimpan.';
                return $modal ? $this->asJson(['message' => $message]) : $this->ok($message, ['keuangan/pengeluaran']);
            }
            if ($modal) {
                Yii::$app->response->setStatusCode(422);
                return $this->asJson(['message' => $error]);
            }
        }
        $positions = $this->expensePositionOptions($areas, $expense);
        $params = compact('expense', 'data', 'areas', 'positions', 'error', 'modal');
        return $modal ? $this->renderPartial('pengeluaran-form', $params) : $this->render('pengeluaran-form', $params);
    }

    public function actionExpense()
    {
        $this->onlyPost();
        return $this->actionPengeluaranForm();
    }

    public function actionPengeluaranDelete($id)
    {
        $this->onlyPost();
        try {
            InfaqRoutingService::deleteExpense($id);
            return $this->ok('Pengeluaran kas dihapus dan saldo diperbarui.', ['keuangan/pengeluaran']);
        } catch (UserException $exception) {
            return $this->financeError($exception, ['keuangan/pengeluaran']);
        }
    }

    public function actionNota($id)
    {
        $path = $this->notaPath($this->findExpense($id)->bukti_nota_path);
        if ($path === null || !is_file($path)) {
            throw new NotFoundHttpException('Nota tidak ditemukan.');
        }
        return Yii::$app->response->sendFile($path, null, ['inline' => true]);
    }

    private function requireReceiptOperator(): void
    {
        if (!InfaqRoutingService::canRecord(ScopeAccess::requireRole('KEUANGAN'))) {
            throw new ForbiddenHttpException('Penerimaan sodaqoh dicatat oleh operator Kelompok.');
        }
    }

    private function findReceipt($id): ?TransaksiInfaqJamaah
    {
        return TerritoryDirectory::isId($id) ? TransaksiInfaqJamaah::findOne($id) : null;
    }

    private function expenses(): \yii\db\ActiveQuery
    {
        return PengeluaranInfaq::find()->where(InfaqRoutingService::expenseAccess(ScopeAccess::requireRole('KEUANGAN')));
    }

    private function findExpense($id): PengeluaranInfaq
    {
        $expense = TerritoryDirectory::isId($id) ? $this->expenses()->andWhere(['pengeluaran_infaq.id' => $id])->one() : null;
        if (!$expense) {
            throw new NotFoundHttpException('Pengeluaran tidak ditemukan.');
        }
        return $expense;
    }

    private function positions($originalId): array
    {
        return $this->positionLabels(ScopeAccess::filter(PosInfaq::find(), 'pos_infaq')
            ->andWhere(['or', ['is_active' => 1], ['id' => $originalId]]));
    }

    private function expensePositionOptions(array $areas, ?PengeluaranInfaq $expense): array
    {
        $positions = [];
        foreach ($areas as $level => $area) {
            $query = InfaqRoutingService::expensePositions($level, $area);
            $positions[$level] = $this->positionLabels(ScopeAccess::filter($query, 'pos_infaq')->andWhere(['is_active' => 1]));
        }
        if ($expense && !isset($positions[$expense->tingkat_wilayah][$expense->pos_infaq_id])) {
            $pos = $expense->posInfaq;
            $positions[$expense->tingkat_wilayah][$pos->id] = $pos->kode_pos . ' · ' . $pos->nama_pos . ' (pos tercatat)';
        }
        return $positions;
    }

    private function positionLabels(ActiveQuery $query): array
    {
        return $query->select(['label' => new Expression("CONCAT(kode_pos, ' · ', nama_pos)"), 'id'])->indexBy('id')
            ->orderBy(['nama_pos' => SORT_ASC, 'id' => SORT_ASC])->column();
    }

    private function formData(array $defaults): array
    {
        foreach (array_intersect_key(Yii::$app->request->post(), $defaults) as $field => $value) {
            if (!is_scalar($value)) {
                throw new \yii\web\BadRequestHttpException('Format isian tidak valid.');
            }
            $defaults[$field] = trim((string) $value);
        }
        return $defaults;
    }

    private function financeError(UserException $exception, ?array $route = null): string|Response
    {
        if ($exception instanceof HttpException) {
            throw $exception;
        }
        return $route === null ? $exception->getMessage() : $this->handle($exception, $route);
    }

    private function uploadNota(): ?string
    {
        $upload = UploadedFile::getInstanceByName('bukti_nota');
        if (!$upload) {
            return null;
        }
        if ($upload->error !== UPLOAD_ERR_OK || $upload->size > 5 * 1024 * 1024) {
            throw new UserException('Unggah nota berukuran maksimal 5 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload->tempName);
        $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extensions[$mime])) {
            throw new UserException('Bukti nota harus berupa PDF, JPG, atau PNG.');
        }
        $filename = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
        $path = $this->notaPath($filename);
        $directory = dirname($path);
        if ((!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) || !$upload->saveAs($path)) {
            throw new UserException('Bukti nota tidak dapat disimpan.');
        }
        chmod($path, 0600);
        return $filename;
    }

    private function notaPath(?string $filename): ?string
    {
        return $filename !== null && preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/D', $filename)
            ? Yii::$app->runtimePath . '/private-nota/' . $filename : null;
    }
}
