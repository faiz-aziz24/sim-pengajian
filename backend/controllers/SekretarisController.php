<?php
namespace backend\controllers;
use Yii;
use backend\models\{JamaahOptions, ServerDataTable, TerritoryOptions};
use yii\base\UserException;
use yii\db\Expression;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, HttpException, NotFoundHttpException};
use common\services\{MusyawarahService, PresensiSyncService, ScopeAccess, TerritoryDirectory, WaGatewayService};
use common\models\{Jamaah, Musyawarah, NotulensiMusyawarah, OperatorRoles, PesertaMusyawarah};
class SekretarisController extends BaseController
{
    private bool $mudaMudi = false;
    private array $params = [];

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $kind = Yii::$app->request->get('agenda');
        if ($kind !== null && $kind !== 'MUDA_MUDI') {
            throw new BadRequestHttpException('Jenis agenda tidak valid.');
        }
        $this->mudaMudi = $kind === 'MUDA_MUDI';
        $manage = !in_array($action->id, ['index', 'data', 'view', 'scan', 'attendance-options', 'mark', 'sync'], true);
        MusyawarahService::role($this->mudaMudi, $manage);
        if ($this->mudaMudi) {
            $this->params = ['agenda' => 'MUDA_MUDI'];
            Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        }
        return true;
    }
    private const COLUMNS = [
        'judul_musyawarah' => 'Agenda',
        'jenis_musyawarah' => 'Jenis',
        'tingkat_wilayah' => 'Tingkat',
        'wilayah' => 'Wilayah',
        'waktu_mulai' => 'Mulai',
        'lokasi_tempat' => 'Lokasi',
        'status_musyawarah' => 'Status',
    ];

    public function actionIndex()
    {
        return $this->render('index', [
            'columns' => self::COLUMNS, 'params' => $this->params, 'mudaMudi' => $this->mudaMudi,
            'canManage' => MusyawarahService::canManage($this->mudaMudi),
        ]);
    }

    public function actionData()
    {
        $query = Musyawarah::find()->asArray()
            ->leftJoin(['k' => 'kelompok'], '[[k.id]] = [[musyawarah.kelompok_id]]')
            ->leftJoin(['d' => 'desa'], '[[d.id]] = COALESCE([[musyawarah.desa_id]], [[k.desa_id]])')
            ->leftJoin(['r' => 'daerah'], '[[r.id]] = COALESCE([[musyawarah.daerah_id]], [[d.daerah_id]])');
        MusyawarahService::filter($query, $this->mudaMudi);

        $select = ['id' => 'musyawarah.id'];
        foreach (array_keys(self::COLUMNS) as $field) {
            $select[$field] = 'musyawarah.' . $field;
        }
        if ($this->mudaMudi) {
            $select['jenis_musyawarah'] = new Expression("'Muda-Mudi'");
        }
        $select['wilayah'] = new Expression("CONCAT_WS(' · ', [[r.nama_daerah]], [[d.nama_desa]], [[k.nama_kelompok]])");
        $page = ServerDataTable::page($query, $select);
        $levels = MusyawarahService::canManage($this->mudaMudi) ? MusyawarahService::levels($this->mudaMudi) : [];
        foreach ($page['data'] as &$row) {
            $row['actions'] = $this->renderPartial('_actions', [
                'id' => $row['id'], 'params' => $this->params,
                'canScan' => $this->mudaMudi && $row['status_musyawarah'] !== 'CANCELLED',
                'editable' => MusyawarahService::canEdit($row['tingkat_wilayah'], $row['status_musyawarah'], $levels),
            ]);
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionParticipants()
    {
        if ($this->mudaMudi) {
            throw new NotFoundHttpException('Peserta Musyawarah Muda-Mudi ditentukan otomatis.');
        }
        $request = Yii::$app->request;
        try {
            $query = MusyawarahService::participantQuery($request->getQueryParams());
        } catch (HttpException $exception) {
            throw $exception;
        } catch (UserException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->asJson(JamaahOptions::page($query));
    }

    public function actionCreate()
    {
        return $this->form(new Musyawarah());
    }

    public function actionUpdate($id)
    {
        $agenda = $this->agenda($id);
        if (!MusyawarahService::canEdit($agenda->tingkat_wilayah, $agenda->status_musyawarah, MusyawarahService::levels($this->mudaMudi))) {
            throw new ForbiddenHttpException('Agenda ini tidak dapat diedit.');
        }
        return $this->form($agenda);
    }

    private function form(Musyawarah $agenda)
    {
        $creating = $agenda->isNewRecord;
        $mudaMudi = $this->mudaMudi;
        $params = $this->params;
        $role = MusyawarahService::role($mudaMudi);
        $fixedScope = $mudaMudi && $role->scope_level !== 'GLOBAL';
        $levels = MusyawarahService::levels($this->mudaMudi);
        $data = MusyawarahService::selectedTerritory($agenda) + [
            'tingkat_wilayah' => $agenda->tingkat_wilayah ?? array_key_first($levels),
            'jenis_musyawarah' => $agenda->jenis_musyawarah ?? 'RUTIN_BULANAN',
            'judul_musyawarah' => $agenda->judul_musyawarah,
            'waktu_mulai' => $agenda->waktu_mulai,
            'waktu_selesai' => $agenda->waktu_selesai,
            'lokasi_tempat' => $agenda->lokasi_tempat,
            'catatan' => $agenda->catatan,
        ];
        if ($fixedScope) {
            $field = TerritoryDirectory::FIELDS[$role->scope_level];
            $data = TerritoryDirectory::resolve($role->scope_level, [$field => $role->$field]) + $data;
        }
        $existing = $creating || $mudaMudi ? [] : PesertaMusyawarah::find()->select('jamaah_id')->where(['musyawarah_id' => $agenda->id])->column();
        $participantIds = $existing;
        $error = null;
        $request = Yii::$app->request;
        $selectedRoles = array_intersect(
            array_filter((array) $request->post('role_types', []), 'is_string'),
            OperatorRoles::ROLE_TYPES
        );
        if ($request->isPost) {
            $post = $request->post();
            foreach (array_intersect_key($post, $data) as $field => $value) {
                $data[$field] = is_scalar($value) ? (string) $value : null;
            }
            try {
                $participantIds = $mudaMudi ? [] : $this->participantInput($post);
                $saved = $creating
                    ? MusyawarahService::create($post, $participantIds, $mudaMudi)
                    : MusyawarahService::update($agenda->id, $post, $participantIds, $mudaMudi);
                return $this->ok($creating ? 'Agenda berhasil ditambahkan.' : 'Perubahan agenda berhasil disimpan.',
                    ['sekretaris/view', 'id' => $saved->id] + $params);
            } catch (HttpException $exception) {
                throw $exception;
            } catch (UserException $exception) {
                $error = $exception->getMessage();
            }
        }

        $territories = $fixedScope ? [] : TerritoryOptions::forActiveRole();
        $selected = [];
        $ids = array_values(array_filter($participantIds, [TerritoryDirectory::class, 'isId']));
        if ($ids) {
            $query = Jamaah::find()->where(['jamaah.id' => $ids])->with('kelompok.desa');
            ScopeAccess::filter($query, 'jamaah');
            foreach ($query->all() as $jamaah) {
                $selected[$jamaah->id] = $jamaah->nama_lengkap . ' · ' . $jamaah->kelompok->nama_kelompok . ' · ' . $jamaah->kelompok->desa->nama_desa;
            }
            foreach (array_intersect($existing, $ids) as $participantId) {
                $selected[$participantId] ??= 'Peserta di luar cakupan peran';
            }
        }

        return $this->render('form', compact('agenda', 'levels', 'data', 'territories', 'selected', 'selectedRoles',
            'error', 'params', 'mudaMudi', 'fixedScope', 'role'));
    }

    private function participantInput(array $post): array
    {
        $json = $post['peserta_json'] ?? '';
        $ids = $json === '' ? ($post['peserta_ids'] ?? []) : (is_string($json) ? json_decode($json, true) : null);
        if (!is_array($ids) || !array_is_list($ids)) {
            throw new UserException('Pilihan peserta tidak valid.');
        }
        return $ids;
    }

    private function agenda($id): Musyawarah
    {
        return MusyawarahService::agenda($id, $this->mudaMudi);
    }

    public function actionView($id)
    {
        $m = $this->agenda($id);
        $not = NotulensiMusyawarah::findOne(['musyawarah_id' => $m->id]);
        $peserta = PesertaMusyawarah::find()->with('jamaah')->where(['musyawarah_id' => $m->id])->all();
        $canManage = MusyawarahService::canManage($this->mudaMudi);
        return $this->render('view', [
            'm' => $m, 'not' => $not, 'peserta' => $peserta, 'params' => $this->params,
            'mudaMudi' => $this->mudaMudi, 'canManage' => $canManage,
            'editable' => $canManage && MusyawarahService::canEdit(
                $m->tingkat_wilayah, $m->status_musyawarah, MusyawarahService::levels($this->mudaMudi)
            ),
        ]);
    }

    public function actionNotulensi($id)
    {
        $this->onlyPost();
        $agenda = $this->agenda($id);
        $request = Yii::$app->request;
        $route = ['sekretaris/view', 'id' => $agenda->id] + $this->params;
        try {
            MusyawarahService::saveDraft($agenda->id, $request->post('pembahasan'), $request->post('keputusan'),
                $request->post('rencana_tindak_lanjut'), $this->mudaMudi);
            return $this->ok('Draf notulensi tersimpan.', $route);
        } catch (UserException $exception) {
            if ($exception instanceof HttpException) {
                throw $exception;
            }
            return $this->handle($exception, $route);
        }
    }

    public function actionApprove($id)
    {
        $this->onlyPost();
        $agenda = $this->agenda($id);
        $route = ['sekretaris/view', 'id' => $agenda->id] + $this->params;
        try {
            MusyawarahService::approveAndQueue($agenda->id, $this->mudaMudi);
            return $this->ok('Notulensi disahkan. Pesan masuk antrean WhatsApp.', $route);
        } catch (UserException $exception) {
            if ($exception instanceof HttpException) {
                throw $exception;
            }
            return $this->handle($exception, $route);
        }
    }

    public function actionAttendance($id, $participantId)
    {
        $this->onlyPost();
        if ($this->mudaMudi) {
            throw new NotFoundHttpException('Gunakan halaman Presensi Musyawarah Muda-Mudi.');
        }
        $agenda = $this->agenda($id);
        $participant = PesertaMusyawarah::findOne(['id' => $participantId, 'musyawarah_id' => $agenda->id]);
        if (!$participant) {
            throw new NotFoundHttpException('Peserta tidak ditemukan.');
        }
        $status = Yii::$app->request->post('status');
        if (!in_array($status, ['HADIR', 'IZIN', 'ALPA'], true)) {
            throw new BadRequestHttpException('Status tidak sesuai.');
        }
        $participant->status_kehadiran = $status;
        $participant->waktu_presensi = $status === 'HADIR' ? date('Y-m-d H:i:s') : null;
        if (!$participant->save()) {
            Yii::$app->session->setFlash('danger', implode(' ', $participant->getFirstErrors()));
        }
        return $this->redirect(['sekretaris/view', 'id' => $agenda->id]);
    }

    private function requireMudaMudi(): void
    {
        if (!$this->mudaMudi) {
            throw new NotFoundHttpException('Presensi Musyawarah Muda-Mudi tidak ditemukan.');
        }
    }

    public function actionScan($id)
    {
        $this->requireMudaMudi();
        $agenda = $this->agenda($id);
        $records = PesertaMusyawarah::find()->with('jamaah')->where(['musyawarah_id' => $agenda->id])
            ->andWhere(['in', 'status_kehadiran', ['HADIR', 'IZIN', 'SAKIT', 'ALPA']])
            ->orderBy(['waktu_presensi' => SORT_DESC, 'id' => SORT_DESC])->limit(100)->all();
        return $this->render('scan', ['agenda' => $agenda, 'records' => $records, 'params' => $this->params]);
    }

    public function actionAttendanceOptions($id)
    {
        $this->requireMudaMudi();
        $agenda = $this->agenda($id);
        if ($agenda->status_musyawarah === 'CANCELLED') {
            throw new BadRequestHttpException('Agenda dibatalkan.');
        }
        return $this->asJson(JamaahOptions::page(MusyawarahService::attendanceOptions($agenda)));
    }

    public function actionMark($id)
    {
        $this->requireMudaMudi();
        $this->onlyPost();
        $request = Yii::$app->request;
        $route = ['sekretaris/scan', 'id' => $id] + $this->params;
        try {
            $jamaahId = $request->post('jamaah_id');
            $status = $request->post('status', 'HADIR');
            $result = $jamaahId === null
                ? MusyawarahService::recordQr($id, $request->post('qr_token'), $status)
                : MusyawarahService::recordAttendance($id, $jamaahId, $status);
        } catch (UserException $exception) {
            if ($exception instanceof HttpException) {
                throw $exception;
            }
            return $this->handle($exception, $route);
        }
        return $this->ok($result['status'] === 'created' ? 'Presensi tersimpan.' : 'Presensi sudah tercatat.', $route);
    }

    public function actionSync()
    {
        $this->requireMudaMudi();
        $this->onlyPost();
        return $this->asJson(['results' => PresensiSyncService::batch(
            (array) Yii::$app->request->getBodyParam('events', []), [MusyawarahService::class, 'recordQr']
        )]);
    }

    public function actionInvite($id)
    {
        $this->onlyPost();
        $m = $this->agenda($id);
        foreach (PesertaMusyawarah::find()->with('jamaah')->where(['musyawarah_id' => $m->id])->each() as $p) {
            if ($p->jamaah && $p->jamaah->no_telepon) {
                WaGatewayService::enqueue($p->jamaah_id, 'WA_REMINDER', $p->jamaah->no_telepon,
                    "*UNDANGAN MUSYAWARAH*\n{$m->judul_musyawarah}\n{$m->waktu_mulai}\nTempat: {$m->lokasi_tempat}",
                    'invite-' . $m->id . '-j-' . $p->jamaah_id);
            }
        }
        return $this->ok('Undangan diantrekan untuk pengiriman.', ['sekretaris/view', 'id' => $id] + $this->params);
    }
}
