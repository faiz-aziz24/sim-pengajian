<?php

namespace backend\controllers;

use backend\models\{ServerDataTable, TerritoryOptions};
use common\models\{JadwalMateri, PosInfaq};
use common\services\{InfaqRoutingService, ProgramInfaqService as Infaq, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, Query};
use yii\helpers\Html;
use yii\web\{HttpException, NotFoundHttpException};

class ProgramInfaqController extends BaseController
{
    private const PROGRAM_COLUMNS = ['nama'=>'Program', 'pos'=>'Pos Infaq', 'tingkat'=>'Tingkat', 'wilayah'=>'Wilayah', 'mulai'=>'Mulai', 'periode'=>'Periode'];
    private const AGENDA_COLUMNS = ['nama'=>'Agenda', 'tingkat'=>'Tingkat', 'mulai'=>'Mulai', 'total'=>'Infaq tercatat (Rp)'];

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        if (!in_array($action->id, ['saya','ir','tagihan-saya'], true)) {
            $session = in_array($action->id, ['pengajian', 'sesi'], true)
                || ($action->id === 'data' && Yii::$app->request->get('section') === 'pengajian');
            InfaqRoutingService::cashRole($session ? $this->cash() : 'UMUM');
        }
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return true;
    }

    public function actionIndex()
    {
        return $this->render('index', ['section'=>'program', 'columns'=>self::PROGRAM_COLUMNS, 'cash'=>'UMUM']);
    }

    public function actionPengajian()
    {
        return $this->render('index', ['section'=>'pengajian', 'columns'=>self::AGENDA_COLUMNS, 'cash'=>$this->cash()]);
    }

    public function actionData($section)
    {
        $cash = $section === 'pengajian' ? $this->cash() : 'UMUM';
        $role = InfaqRoutingService::cashRole($cash);
        if ($section === 'program') {
            $query = Infaq::programs($role)
                ->leftJoin(['k'=>'kelompok'],'k.id=p.kelompok_id')->leftJoin(['d'=>'desa'],'d.id=p.desa_id')
                ->innerJoin(['a'=>'daerah'],'a.id=p.daerah_id');
            $select = ['id'=>'p.id','nama'=>'p.nama','pos'=>'pos.nama_pos','tingkat'=>'p.tingkat',
                'wilayah'=>new Expression('COALESCE(k.nama_kelompok,d.nama_desa,a.nama_daerah)'),'mulai'=>'p.mulai','periode'=>'p.periode'];
        } elseif ($section === 'pengajian') {
            $query = (new Query())->from(['j'=>'jadwal_pengajian'])->where(['j.jenis_agenda'=>Infaq::sessionType($cash)]);
            $totals = self::sessionReceipts($cash)->select(new Expression('COALESCE(SUM(i.jumlah_infaq),0)'))
                ->andWhere('i.jadwal_id=j.id');
            if ($role->scope_level !== 'GLOBAL') {
                $field = TerritoryDirectory::FIELDS[$role->scope_level];
                $query->andWhere(['j.tingkat'=>$role->scope_level, 'j.' . $field=>$role->$field]);
            }
            $select = ['id'=>'j.id','nama'=>'j.judul_kegiatan','tingkat'=>'j.tingkat','mulai'=>'j.waktu_mulai',
                'total'=>new Expression('(' . $totals->createCommand()->getRawSql() . ')')];
        } else {
            throw new NotFoundHttpException('Daftar infaq tidak ditemukan.');
        }
        $page = ServerDataTable::page($query, $select);
        foreach ($page['data'] as &$row) {
            $route = $section === 'program' ? 'program-infaq/view' : 'program-infaq/sesi';
            $row['actions'] = Html::a('Buka', [$route, 'id'=>$row['id'], 'kas'=>$cash === 'MUDA_MUDI' ? $cash : null], ['class'=>'btn btn-sm btn-outline-primary']);
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionForm()
    {
        $role = ScopeAccess::requireRole('BENDAHARA');
        $default = ['tingkat'=>$role->scope_level === 'GLOBAL' ? 'DAERAH' : $role->scope_level,
            'mulai'=>date('Y-m-d'),'skema'=>'BOBOT','pembulatan'=>5000,'referensi'=>bin2hex(random_bytes(20))] + Infaq::roleTerritory($role);
        $data = $default;
        $error = null;
        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post() + $default;
            try {
                $id = Infaq::createProgram($role, $data);
                return $this->ok('Program infaq dibuat.', ['program-infaq/view','id'=>$id]);
            } catch (UserException $exception) {
                $error = $this->message($exception);
            }
        }
        // Re-render only scalar values in form controls after validation.
        $tarif = is_array($data['tarif'] ?? null) ? array_filter($data['tarif'], 'is_scalar') : [];
        $data = array_filter($data, 'is_scalar') + $default;
        $data['tarif'] = $tarif;
        $levels = $role->scope_level === 'GLOBAL' ? TerritoryDirectory::FIELDS : [$role->scope_level=>$role->scope_level];
        $territories = TerritoryOptions::forActiveRole();
        $positions = $this->positions();
        $groupPositions = $this->positions(PosInfaq::find()->where(['tingkat_penerima'=>'KELOMPOK']));
        return $this->render('form', compact('data','levels','territories','positions','groupPositions','error'));
    }

    public function actionView($id)
    {
        $role = ScopeAccess::requireRole('BENDAHARA');
        $program = Infaq::program($role, $id);
        $amounts = (new Query())->from(['i'=>Infaq::invoices()->andWhere(['g.program_id'=>$program['id']])])
            ->select(['i.program_kelompok_id','wajib'=>new Expression('SUM(i.pokok)'),
                'pokok'=>new Expression('SUM(i.bayar_pokok)'), 'pembulatan'=>new Expression('SUM(i.bayar_bulat)'),
                'sukarela'=>new Expression('SUM(i.sukarela)')])->groupBy('i.program_kelompok_id');
        $received = (new Query())->from(['r'=>'penyaluran_infaq_berjenjang'])->innerJoin(['x'=>'transaksi_infaq_jamaah'],'x.id=r.transaksi_infaq_id')
            ->innerJoin(['y'=>'bayar_program_infaq'],'y.id=x.pembayaran_program_id')->innerJoin(['t'=>'tagihan_infaq'],'t.id=y.tagihan_id')
            ->innerJoin(['c'=>'program_infaq_kelompok'],'c.id=t.program_kelompok_id')
            ->where(['r.tingkat_tujuan'=>$program['tujuan'], 'r.status_penyaluran'=>'DITERIMA','c.program_id'=>$program['id']])
            ->select(['c.id','total'=>new Expression('SUM(r.nominal)')])->groupBy('c.id');
        $groups = Infaq::groups($role,$program)->leftJoin(['a'=>$amounts],'a.program_kelompok_id=g.id')
            ->leftJoin(['r'=>$received],'r.id=g.id')->select([
                'id'=>'k.id','nama'=>'k.nama_kelompok','approval'=>'g.id','a.wajib','a.pokok','a.pembulatan','a.sukarela','diterima'=>'r.total',
            ])->orderBy(['k.nama_kelompok'=>SORT_ASC,'k.id'=>SORT_ASC])->all();
        $canOpen = in_array($role->scope_level,['GLOBAL','KELOMPOK'],true);
        return $this->render('view', compact('program','groups','canOpen'));
    }

    public function actionKelompok($id, $kelompok)
    {
        $role = ScopeAccess::requireRole('BENDAHARA');
        $program = Infaq::program($role,$id);
        $group = Infaq::group($role,$program,$kelompok,true);
        $error = null;
        if (Yii::$app->request->isPost) {
            try {
                $choices = Yii::$app->request->post('golongan',[]);
                $categories = Yii::$app->request->post('kategori',[]);
                if (!is_array($choices) || !is_array($categories)) {
                    throw new UserException('Isian golongan tidak valid.');
                }
                Infaq::issue($role,$program,$kelompok,$choices,$categories);
                return $this->ok('Tagihan disahkan dan tersedia pada akun jamaah.', ['program-infaq/kelompok','id'=>$id,'kelompok'=>$kelompok]);
            } catch (UserException $exception) {
                $error = $this->message($exception);
            }
        }
        if (!$group['id']) {
            $members = Infaq::roster($kelompok);
            return $this->render('issue', compact('program','group','members','error'));
        }
        $invoices = Infaq::invoices()->andWhere(['g.id'=>$group['id']])->orderBy(['j.nama_lengkap'=>SORT_ASC,'t.id'=>SORT_ASC])->all();
        $assistance = Infaq::assistanceBalance($group['id']);
        return $this->render('group', compact('program','group','invoices','assistance','error'));
    }

    public function actionBayar($id)
    {
        $role = ScopeAccess::requireRole('BENDAHARA');
        $invoice = $this->invoice($id);
        Infaq::requireCashScope($role,'KELOMPOK',$invoice);
        $data = ['referensi'=>bin2hex(random_bytes(20)), 'jenis'=>'BAYAR'];
        $error = null;
        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post() + $data;
            try {
                Infaq::recordPayment($role,$id,$data);
                return $this->ok('Pembayaran atau alokasi bantuan tercatat.', ['program-infaq/bayar','id'=>$id]);
            } catch (UserException $exception) {
                $error = $this->message($exception);
            }
        }
        $data = array_filter($data, 'is_scalar');
        $history = Infaq::paymentHistory($id);
        $assistance = Infaq::assistanceBalance($invoice['program_kelompok_id']);
        return $this->render('payment', compact('invoice','history','assistance','data','error'));
    }

    public function actionSesi($id)
    {
        $cash = $this->cash();
        $role = InfaqRoutingService::cashRole($cash);
        [$schedule, $territory] = Infaq::sessionAgenda($role, $id, $cash);
        $error = null;
        $data = ['referensi'=>bin2hex(random_bytes(20)),'infaq'=>[[]]];
        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post() + $data;
            try {
                Infaq::recordSession($role, $id, $data, $cash);
                return $this->ok('Penerimaan sesi dicatat.', ['program-infaq/sesi','id'=>$id,'kas'=>$cash === 'MUDA_MUDI' ? $cash : null]);
            } catch (UserException $exception) {
                $error = $this->message($exception);
            }
        }
        $positions = $this->positions(PosInfaq::find()->where([
            'tingkat_penerima'=>Infaq::sessionLevels($schedule->tingkat, $cash),
        ])->andWhere(['or',['daerah_id'=>null],['daerah_id'=>$territory['daerah_id']]])
            ->andWhere(['or',['desa_id'=>null],['desa_id'=>$territory['desa_id']]])
            ->andWhere(['or',['kelompok_id'=>null],['kelompok_id'=>$territory['kelompok_id']]]));
        $sessions = [];
        foreach ($schedule->getMateri()->all() as $material) {
            $sessions[$material->id] = self::sessionName($material->urutan,$material->jenis,$material->judul);
        }
        $history = self::sessionReceipts($cash)->leftJoin(['p'=>'pos_infaq'],'p.id=i.pos_infaq_id')
            ->select(['i.*','nama_pos'=>'p.nama_pos'])->andWhere(['i.jadwal_id'=>$id])->orderBy(['i.id'=>SORT_DESC])->all();
        return $this->render('session', compact('schedule','positions','sessions','history','data','error','cash'));
    }

    public function actionSaya()
    {
        $id = Yii::$app->user->id;
        $profile = Infaq::latestIr($id);
        $invoices = Infaq::invoices()->andWhere(['t.jamaah_id'=>$id])->orderBy(['t.id'=>SORT_DESC])->all();
        return $this->render('saya', compact('profile','invoices'));
    }

    public function actionIr()
    {
        $this->onlyPost();
        try {
            Infaq::saveIr(Yii::$app->user->id,Yii::$app->request->post());
            return $this->ok('Acuan IR terbaru disimpan.', ['program-infaq/saya']);
        } catch (UserException $exception) {
            Yii::$app->session->setFlash('danger',$this->message($exception));
            return $this->redirect(['program-infaq/saya']);
        }
    }

    public function actionTagihanSaya($id)
    {
        $invoice = $this->invoice($id, Yii::$app->user->id);
        $history = Infaq::paymentHistory($id);
        return $this->render('invoice', compact('invoice','history'));
    }

    private function cash()
    {
        return Yii::$app->request->get('kas', 'UMUM');
    }

    private static function sessionReceipts(string $cash): Query
    {
        return (new Query())->from(['i'=>'infaq_pengajian'])->leftJoin(['t'=>'transaksi_infaq_jamaah'], 't.id=i.transaksi_id')
            ->where($cash === 'UMUM' ? ['or', ['t.jenis_kas'=>'UMUM'], ['t.id'=>null]] : ['t.jenis_kas'=>$cash]);
    }

    private function invoice($id, $owner = null): array
    {
        $invoice = TerritoryDirectory::isId($id) ? Infaq::invoices()->andWhere(['t.id'=>$id])
            ->andFilterWhere(['t.jamaah_id'=>$owner])->one() : false;
        return $invoice ?: throw new NotFoundHttpException('Tagihan tidak ditemukan.');
    }

    private function message(UserException $exception): string
    {
        if ($exception instanceof HttpException) {
            throw $exception;
        }
        return $exception->getMessage();
    }

    private function positions(?\yii\db\ActiveQuery $query = null): array
    {
        $positions = [];
        foreach (ScopeAccess::filter($query ?? PosInfaq::find(),'pos_infaq')->andWhere(['is_active'=>1])
            ->orderBy(['nama_pos'=>SORT_ASC,'id'=>SORT_ASC])->all() as $position) {
            $positions[$position->id] = $position->kode_pos . ' · ' . $position->nama_pos . ' · ' . $position->tingkat_penerima;
        }
        return $positions;
    }

    private static function sessionName($order, string $type, ?string $title): string
    {
        return $order . '. ' . (JadwalMateri::JENIS[$type] ?? $type) . ($title ? ' · ' . mb_strimwidth($title,0,70,'…') : '');
    }
}
