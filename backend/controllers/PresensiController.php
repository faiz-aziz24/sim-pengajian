<?php
namespace backend\controllers;
use backend\models\{JamaahOptions, ServerDataTable, TerritoryOptions};
use common\models\{JadwalPengajian, Kelompok, Penceramah, PresensiJamaah};
use common\services\{JadwalMateriService, JadwalPengajianService, PresensiSyncService, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, Query};
use yii\web\{BadRequestHttpException, ForbiddenHttpException, HttpException, NotFoundHttpException};
class PresensiController extends BaseController
{
    public function beforeAction($a){if(!parent::beforeAction($a))return false;ScopeAccess::requireRole('PRESENSI');return true;}
    private const COLUMNS = [
        'judul_kegiatan' => 'Kegiatan',
        'tingkat' => 'Tingkat',
        'wilayah' => 'Wilayah',
        'masjid' => 'Lokasi Masjid',
        'waktu_mulai' => 'Mulai',
        'status_kegiatan' => 'Status',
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
        $page = ServerDataTable::page($query, [
            'id' => 'jadwal_pengajian.id',
            'judul_kegiatan' => 'jadwal_pengajian.judul_kegiatan',
            'tingkat' => 'jadwal_pengajian.tingkat',
            'wilayah' => new Expression("CONCAT_WS(' · ', [[r.nama_daerah]], [[d.nama_desa]], [[k.nama_kelompok]])"),
            'masjid' => 'lokasi.nama_masjid',
            'waktu_mulai' => 'jadwal_pengajian.waktu_mulai',
            'status_kegiatan' => 'jadwal_pengajian.status_kegiatan',
            'daerah_id' => 'r.id',
            'desa_id' => 'd.id',
            'kelompok_id' => 'k.id',
        ]);
        $role = ScopeAccess::currentRole();
        foreach ($page['data'] as &$row) {
            $row['actions'] = $this->renderPartial('_actions', [
                'id' => $row['id'],
                'editable' => JadwalPengajianService::canEdit($row['tingkat'], $row['status_kegiatan'], $row, $role),
            ]);
            unset($row['daerah_id'], $row['desa_id'], $row['kelompok_id']);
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
            JadwalPengajianService::selectedTerritory($schedule), ScopeAccess::currentRole())) {
            throw new ForbiddenHttpException('Jadwal ini tidak dapat diedit.');
        }
        return $this->form($schedule);
    }

    private function form(JadwalPengajian $schedule)
    {
        $levels = TerritoryDirectory::levelsForScope(ScopeAccess::currentRole()->scope_level);
        $data = JadwalPengajianService::selectedTerritory($schedule) + $schedule->getAttributes([
            'judul_kegiatan', 'lokasi_masjid_id', 'waktu_mulai', 'waktu_selesai',
        ]);
        $data['tingkat'] = $schedule->tingkat ?? array_key_first($levels);
        $materials = $schedule->isNewRecord ? [] : $schedule->getMateri()->select(JadwalMateriService::FIELDS)->asArray()->all();
        $error = null;
        $request = Yii::$app->request;
        if ($request->isPost) {
            $post = $request->post();
            foreach (array_intersect_key($post, $data) as $field => $value) {
                $data[$field] = is_scalar($value) ? (string) $value : null;
            }
            try {
                $materials = JadwalMateriService::input($post) ?? $materials;
                JadwalPengajianService::save($schedule->id, $post);
                return $this->ok($schedule->isNewRecord ? 'Jadwal pengajian berhasil ditambahkan.'
                    : 'Perubahan jadwal berhasil disimpan.', ['presensi/index']);
            } catch (HttpException $exception) {
                throw $exception;
            } catch (UserException $exception) {
                $error = $exception->getMessage();
            }
        }

        $territories = TerritoryOptions::forActiveRole();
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
        $speakers = Penceramah::find()->select('j.nama_lengkap')
            ->innerJoin(['j' => 'jamaah'], '[[j.id]] = [[penceramah.jamaah_id]]')
            ->indexBy('penceramah.id')->orderBy(['j.nama_lengkap' => SORT_ASC, 'penceramah.id' => SORT_ASC])->column();
        return $this->render('form', compact('schedule', 'levels', 'data', 'territories', 'places', 'placeAttributes', 'speakers', 'materials', 'error'));
    }

    private function schedule($id): JadwalPengajian
    {
        if (!TerritoryDirectory::isId($id)) {
            throw new NotFoundHttpException('Jadwal pengajian tidak ditemukan.');
        }
        return ScopeAccess::requireRecord(JadwalPengajian::findOne((string) $id));
    }

    public function actionScan($id)
    {
        $schedule = $this->schedule($id);
        $records = PresensiJamaah::find()->where(['jadwal_id' => $schedule->id])->with('jamaah')
            ->orderBy(['id' => SORT_DESC])->limit(100)->all();
        return $this->render('scan', compact('schedule', 'records'));
    }

    public function actionParticipants($id)
    {
        $schedule = $this->schedule($id);
        if ($schedule->status_kegiatan === 'CANCELLED') {
            throw new BadRequestHttpException('Jadwal dibatalkan.');
        }
        $recorded = (new Query())->from(['p' => PresensiJamaah::tableName()])
            ->where(['p.jadwal_id' => $schedule->id])
            ->andWhere('[[p.jamaah_id]] = [[jamaah.id]]');
        $available = PresensiSyncService::participantQuery($schedule)->andWhere(['not exists', $recorded]);
        return $this->asJson(JamaahOptions::page($available));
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
    public function actionSync(){ $this->onlyPost();Yii::$app->response->format=\yii\web\Response::FORMAT_JSON;
        $body=Yii::$app->request->getBodyParams();return ['results'=>PresensiSyncService::batch((array)($body['events']??[]))];
    }
}
