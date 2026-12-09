<?php
namespace backend\controllers;
use backend\models\{JamaahOptions, ServerDataTable, TerritoryOptions};
use common\models\{JadwalMateri, JadwalPengajian, Jamaah, Kelompok, OperatorRoles, PresensiJamaah};
use common\services\{JadwalMateriService, JadwalPemateriService, JadwalPengajianService, PresensiAgendaAccess, PresensiGenerusService, PresensiSyncService, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, Query};
use yii\web\{BadRequestHttpException, ForbiddenHttpException, HttpException, NotFoundHttpException};
class PresensiController extends BaseController
{
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        PresensiAgendaAccess::role();
        return true;
    }
    private const COLUMNS = [
        'judul_kegiatan' => 'Kegiatan',
        'tingkat' => 'Tingkat',
        'wilayah' => 'Wilayah',
        'masjid' => 'Lokasi Masjid',
        'waktu_mulai' => 'Mulai',
        'status_kegiatan' => 'Status',
        'jenis_agenda' => 'Jenis agenda',
    ];

    public function actionIndex()
    {
        return $this->render('index', ['columns' => self::COLUMNS]);
    }

    public function actionData()
    {
        $query = JadwalPengajian::find()->asArray()
            ->leftJoin(['k' => 'kelompok'], '[[k.id]] = [[jadwal_pengajian.kelompok_id]]')
            ->leftJoin(['d' => 'desa'], '[[d.id]] = COALESCE([[jadwal_pengajian.desa_id]], [[k.desa_id]])')
            ->leftJoin(['r' => 'daerah'], '[[r.id]] = COALESCE([[jadwal_pengajian.daerah_id]], [[d.daerah_id]])')
            ->innerJoin(['lokasi' => 'kelompok'], '[[lokasi.id]] = [[jadwal_pengajian.lokasi_masjid_id]]');
        ScopeAccess::filter($query, 'jadwal_pengajian');
        $query->andWhere(['jadwal_pengajian.jenis_agenda'=>array_keys(PresensiAgendaAccess::types())]);
        $page = ServerDataTable::page($query, [
            'id' => 'jadwal_pengajian.id',
            'judul_kegiatan' => 'jadwal_pengajian.judul_kegiatan',
            'tingkat' => 'jadwal_pengajian.tingkat',
            'wilayah' => new Expression("CONCAT_WS(' · ', [[r.nama_daerah]], [[d.nama_desa]], [[k.nama_kelompok]])"),
            'masjid' => 'lokasi.nama_masjid',
            'waktu_mulai' => 'jadwal_pengajian.waktu_mulai',
            'status_kegiatan' => 'jadwal_pengajian.status_kegiatan',
            'jenis_agenda' => new Expression("CASE WHEN jadwal_pengajian.jenis_agenda='GENERUS' THEN 'Generus' ELSE 'Umum' END"),
            'agenda_type' => 'jadwal_pengajian.jenis_agenda',
            'daerah_id' => 'r.id',
            'desa_id' => 'd.id',
            'kelompok_id' => 'k.id',
        ]);
        $role = PresensiAgendaAccess::role();
        $recordable = PresensiAgendaAccess::types(true);
        foreach ($page['data'] as &$row) {
            $row['actions'] = $this->renderPartial('_actions', [
                'id' => $row['id'],
                'canRecord' => isset($recordable[$row['agenda_type']]),
                'editable' => JadwalPengajianService::canEdit($row['tingkat'], $row['status_kegiatan'], $row, $role),
            ]);
            unset($row['agenda_type'], $row['daerah_id'], $row['desa_id'], $row['kelompok_id']);
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionSchedule()
    {
        return $this->form(new JadwalPengajian());
    }

    public function actionUpdate($id)
    {
        $schedule = $this->schedule($id);
        if (!JadwalPengajianService::canEdit($schedule->tingkat, $schedule->status_kegiatan,
            JadwalPengajianService::selectedTerritory($schedule), PresensiAgendaAccess::role())) {
            throw new ForbiddenHttpException('Jadwal ini tidak dapat diedit.');
        }
        return $this->form($schedule);
    }

    private function form(JadwalPengajian $schedule)
    {
        $role = PresensiAgendaAccess::role();
        $types = PresensiAgendaAccess::types();
        $fixedScope = $role->scope_level !== 'GLOBAL';
        $levels = TerritoryDirectory::levelsForScope($role->scope_level);
        $data = JadwalPengajianService::selectedTerritory($schedule) + $schedule->getAttributes([
            'judul_kegiatan', 'lokasi_masjid_id', 'waktu_mulai', 'waktu_selesai',
        ]);
        $data['tingkat'] = $schedule->tingkat ?? array_key_first($levels);
        $data['jenis_agenda'] = $schedule->jenis_agenda ?? array_key_first($types);
        $fixedData = [];
        if ($fixedScope) {
            $fixedData = ['tingkat'=>$role->scope_level] + JadwalPengajianService::resolveScope([], $role);
            if ($role->scope_level === 'KELOMPOK') {
                $fixedData['lokasi_masjid_id'] = $role->kelompok_id;
            }
        }
        $data = $fixedData + $data;
        $selected = $schedule->isNewRecord ? [] : PresensiGenerusService::selected($schedule->id);
        $stored = $schedule->isNewRecord ? [] : $schedule->getMateri()->with('pemateri')->all();
        $materials = array_map(static fn (JadwalMateri $row) => $row->getAttributes(JadwalMateriService::FIELDS), $stored);
        $speakers = [];
        foreach ($stored as $row) {
            if ($row->pemateri) {
                $speakers[$row->pemateri_jamaah_id] = $row->pemateri->nama_lengkap;
            }
        }
        $error = null;
        $request = Yii::$app->request;
        if ($request->isPost) {
            $post = $request->post();
            foreach (array_intersect_key($post, $data) as $field => $value) {
                $data[$field] = is_scalar($value) ? (string) $value : null;
            }
            $data = $fixedData + $data;
            try {
                $materials = JadwalMateriService::input($post) ?? $materials;
                JadwalPengajianService::save($schedule->id, $post);
                return $this->ok($schedule->isNewRecord ? 'Jadwal pengajian berhasil ditambahkan.'
                    : 'Perubahan jadwal berhasil disimpan.', ['presensi/index']);
            } catch (HttpException $exception) {
                throw $exception;
            } catch (UserException $exception) {
                $error = $exception->getMessage();
                if ($data['jenis_agenda'] === 'GENERUS') {
                    try {
                        $ids = PresensiGenerusService::input($post);
                        $territory = JadwalPengajianService::resolveScope($data, $role);
                        if ($ids !== null) {
                            $retained = array_filter($selected, static fn ($row) => in_array((string)$row['id'], $ids, true));
                            $eligible = PresensiGenerusService::candidates($data['tingkat'], $territory)
                                ->andWhere(['jamaah.id'=>array_diff($ids, array_column($retained, 'id'))])
                                ->select(['id'=>'jamaah.id','text'=>PresensiGenerusService::label()])->asArray()->all();
                            $selected = [...$retained, ...$eligible];
                        }
                    } catch (UserException) {
                        // Keep the saved selection if the submitted list cannot be used.
                    }
                }
            }
        }

        $territories = $fixedScope ? [] : TerritoryOptions::forActiveRole();
        $locationQuery = Kelompok::find()->with('desa');
        ScopeAccess::filter($locationQuery, 'kelompok');
        $places = [];
        $placeAttributes = [];
        foreach ($locationQuery->orderBy(['nama_masjid' => SORT_ASC, 'id' => SORT_ASC])->all() as $location) {
            $places[$location->id] = $location->nama_masjid . ' · ' . $location->nama_kelompok;
            $placeAttributes[$location->id] = [
                'data-daerah-id' => $location->desa?->daerah_id,
                'data-desa-id' => $location->desa_id,
                'data-kelompok-id' => $location->id,
            ];
        }
        if ($error !== null) {
            $speakerIds = [];
            foreach ($materials as $row) {
                $id = $row['pemateri_jamaah_id'] ?? null;
                if (isset(JadwalMateri::JENIS[$row['jenis']]) && TerritoryDirectory::isId($id) && !isset($speakers[$id])) {
                    $speakerIds[$row['jenis']][] = $id;
                }
            }
            if ($speakerIds) {
                try {
                    $territory = JadwalPengajianService::resolveScope($data, $role);
                    $selection = new JadwalPengajian(['tingkat' => $data['tingkat']]);
                    JadwalPengajianService::applyPeriod($selection, $data);
                    foreach ($speakerIds as $type => $ids) {
                        $speakers += JadwalPemateriService::eligible($type, $selection->tingkat, $territory, $selection->waktu_mulai)
                            ->andWhere(['jamaah.id' => $ids])->select(['jamaah.nama_lengkap', 'jamaah.id'])->indexBy('id')->column();
                    }
                } catch (UserException) {
                    // The original validation error is displayed above the form.
                }
            }
        }
        $mubalighIds = [];
        foreach ($materials as $row) {
            $id = $row['pemateri_jamaah_id'] ?? null;
            if (isset($speakers[$id]) && in_array($row['jenis'], JadwalPemateriService::MUBALIGH_MATERIALS, true)) {
                $mubalighIds[] = $id;
            }
        }
        $mubalighLabels = [];
        if ($mubalighIds) {
            try {
                $territory = JadwalPengajianService::resolveScope($data, $role);
                $mubalighLabels = JadwalPemateriService::mubalighLabels($mubalighIds, $territory);
            } catch (UserException) {
                // Incomplete or invalid territory is already shown by the schedule form.
            }
        }
        $jenjang = isset($types['GENERUS']) ? (new Query())->from('mst_ppg_jenjang')->select('nama')->indexBy('kode')->orderBy('urutan')->column() : [];
        $selectedJenjang = array_intersect(
            array_filter((array) $request->post('jenjang_generus', []), 'is_string'),
            array_keys($jenjang)
        );
        $hasActivePeriod = isset($types['GENERUS']) && (new Query())->from('ppg_periode')->where(['is_active'=>1])->exists();
        return $this->render('form', compact('schedule', 'levels', 'data', 'territories', 'places', 'placeAttributes',
            'speakers', 'mubalighLabels', 'materials', 'error', 'types', 'fixedScope', 'role', 'selected', 'jenjang', 'selectedJenjang', 'hasActivePeriod'));
    }

    public function actionSpeakerOptions($id = null)
    {
        $role = PresensiAgendaAccess::role();
        if ($id !== null) {
            $existing = $this->schedule($id);
            if (!JadwalPengajianService::canEdit($existing->tingkat, $existing->status_kegiatan,
                JadwalPengajianService::selectedTerritory($existing), $role)) {
                throw new ForbiddenHttpException('Jadwal ini tidak dapat diedit.');
            }
        }
        $data = Yii::$app->request->getQueryParams();
        $type = $data['jenis'] ?? null;
        if (!is_string($type) || !isset(JadwalMateri::JENIS[$type])) {
            throw new BadRequestHttpException('Pilih jenis materi.');
        }
        try {
            $territory = JadwalPengajianService::resolveScope($data, $role);
            $schedule = new JadwalPengajian(['id' => $id, 'tingkat' => $data['tingkat'] ?? $role->scope_level]);
            JadwalPengajianService::applyPeriod($schedule, $data);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (UserException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
        $page = JamaahOptions::page(JadwalPemateriService::available($type, $territory, $schedule));
        if (in_array($type, JadwalPemateriService::MUBALIGH_MATERIALS, true)) {
            $labels = JadwalPemateriService::mubalighLabels(array_column($page['results'], 'id'), $territory);
            foreach ($page['results'] as &$speaker) {
                if (isset($labels[$speaker['id']])) {
                    $speaker['text'] .= ' · ' . $labels[$speaker['id']];
                }
            }
            unset($speaker);
        }
        return $this->asJson($page);
    }

    public function actionGenerusOptions()
    {
        PresensiAgendaAccess::requireType('GENERUS');
        $role = PresensiAgendaAccess::role();
        $data = Yii::$app->request->getQueryParams();
        $jenjang = $data['jenjang'] ?? [];
        if (is_string($jenjang)) {
            $jenjang = $jenjang === '' ? [] : [$jenjang];
        }
        if (!is_array($jenjang) || !array_is_list($jenjang) || count($jenjang) > 50) {
            throw new BadRequestHttpException('Jenjang PPG tidak valid.');
        }
        foreach ($jenjang as $kode) {
            if (!is_string($kode) || $kode === '' || strlen($kode) > 24) {
                throw new BadRequestHttpException('Jenjang PPG tidak valid.');
            }
        }
        try {
            $territory = JadwalPengajianService::resolveScope($data, $role);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (UserException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
        $level = $data['tingkat'] ?? $role->scope_level;
        return $this->asJson(JamaahOptions::page(PresensiGenerusService::candidates($level, $territory)
            ->andFilterWhere(['c.jenjang_kode'=>array_unique($jenjang)]), PresensiGenerusService::label()));
    }

    private function schedule($id): JadwalPengajian
    {
        if (!TerritoryDirectory::isId($id)) {
            throw new NotFoundHttpException('Jadwal pengajian tidak ditemukan.');
        }
        $schedule = ScopeAccess::requireRecord(JadwalPengajian::findOne((string) $id));
        PresensiAgendaAccess::requireType($schedule->jenis_agenda);
        return $schedule;
    }

    public function actionScan($id)
    {
        $schedule = $this->schedule($id);
        PresensiAgendaAccess::requireType($schedule->jenis_agenda, true);
        $visible = ScopeAccess::filter(Jamaah::find(), 'jamaah')->select('jamaah.id');
        $records = PresensiJamaah::find()->where(['jadwal_id' => $schedule->id, 'jamaah_id'=>$visible])->with('jamaah')
            ->orderBy(['id' => SORT_DESC])->limit(100)->all();
        return $this->render('scan', compact('schedule', 'records'));
    }

    public function actionParticipants($id)
    {
        $schedule = $this->schedule($id);
        PresensiAgendaAccess::requireType($schedule->jenis_agenda, true);
        if ($schedule->status_kegiatan === 'CANCELLED') {
            throw new BadRequestHttpException('Jadwal dibatalkan.');
        }
        $recorded = (new Query())->from(['p' => PresensiJamaah::tableName()])
            ->where(['p.jadwal_id' => $schedule->id])
            ->andWhere('[[p.jamaah_id]] = [[jamaah.id]]');
        $available = PresensiSyncService::participantQuery($schedule)->andWhere(['not exists', $recorded]);
        $label = $schedule->jenis_agenda === 'GENERUS' ? new Expression("CONCAT_WS(' · ', jamaah.nama_lengkap, r.jenjang_nama, k.nama_kelompok)") : null;
        return $this->asJson(JamaahOptions::page($available, $label));
    }

    public function actionMark($id)
    {
        $this->onlyPost();
        $request = Yii::$app->request;
        $route = ['presensi/scan', 'id' => $id];
        try {
            $jamaahId = $request->post('jamaah_id');
            $status = $request->post('status', 'HADIR');
            $result = $jamaahId === null
                ? PresensiSyncService::record($id, $request->post('qr_token'), $status)
                : PresensiSyncService::recordManual($id, $jamaahId, $status);
        } catch (ForbiddenHttpException | NotFoundHttpException $error) {
            throw $error;
        } catch (\Throwable $error) {
            return $this->handle($error, $route);
        }
        return $this->ok($result['status'] === 'created' ? 'Presensi tersimpan.' : 'Presensi sudah tercatat.', $route);
    }
    public function actionSync(){ $this->onlyPost();ScopeAccess::requireRole(OperatorRoles::ATTENDANCE_ROLES);Yii::$app->response->format=\yii\web\Response::FORMAT_JSON;
        $body=Yii::$app->request->getBodyParams();return ['results'=>PresensiSyncService::batch((array)($body['events']??[]))];
    }
}
