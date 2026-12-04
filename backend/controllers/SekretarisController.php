<?php
namespace backend\controllers;
use Yii;
use backend\models\{JamaahOptions, ServerDataTable, TerritoryOptions};
use yii\base\UserException;
use yii\db\Expression;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, HttpException, NotFoundHttpException};
use common\services\{MusyawarahService, ScopeAccess, TerritoryDirectory, WaGatewayService};
use common\models\{Jamaah, Musyawarah, NotulensiMusyawarah, PesertaMusyawarah};
class SekretarisController extends BaseController
{
    public function beforeAction($a){if(!parent::beforeAction($a))return false;ScopeAccess::requireRole('SEKRETARIS');return true;}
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
        return $this->render('index', ['columns' => self::COLUMNS]);
    }

    public function actionData()
    {
        $query = Musyawarah::find()->asArray()
            ->leftJoin(['k' => 'kelompok'], '[[k.id]] = [[musyawarah.kelompok_id]]')
            ->leftJoin(['d' => 'desa'], '[[d.id]] = COALESCE([[musyawarah.desa_id]], [[k.desa_id]])')
            ->leftJoin(['r' => 'daerah'], '[[r.id]] = COALESCE([[musyawarah.daerah_id]], [[d.daerah_id]])');
        ScopeAccess::filter($query, 'musyawarah');

        $select = ['id' => 'musyawarah.id'];
        foreach (array_keys(self::COLUMNS) as $field) {
            $select[$field] = 'musyawarah.' . $field;
        }
        $select['wilayah'] = new Expression("CONCAT_WS(' · ', [[r.nama_daerah]], [[d.nama_desa]], [[k.nama_kelompok]])");
        $page = ServerDataTable::page($query, $select);
        $levels = MusyawarahService::levels();
        foreach ($page['data'] as &$row) {
            $row['actions'] = $this->renderPartial('_actions', [
                'id' => $row['id'],
                'editable' => MusyawarahService::canEdit($row['tingkat_wilayah'], $row['status_musyawarah'], $levels),
            ]);
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionParticipants()
    {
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
        if (!MusyawarahService::canEdit($agenda->tingkat_wilayah, $agenda->status_musyawarah, MusyawarahService::levels())) {
            throw new ForbiddenHttpException('Agenda ini tidak dapat diedit.');
        }
        return $this->form($agenda);
    }

    private function form(Musyawarah $agenda)
    {
        $creating = $agenda->isNewRecord;
        $levels = MusyawarahService::levels();
        $data = MusyawarahService::selectedTerritory($agenda) + [
            'tingkat_wilayah' => $agenda->tingkat_wilayah ?? array_key_first($levels),
            'jenis_musyawarah' => $agenda->jenis_musyawarah ?? 'RUTIN_BULANAN',
            'judul_musyawarah' => $agenda->judul_musyawarah,
            'waktu_mulai' => $agenda->waktu_mulai,
            'waktu_selesai' => $agenda->waktu_selesai,
            'lokasi_tempat' => $agenda->lokasi_tempat,
            'catatan' => $agenda->catatan,
        ];
        $existing = $creating ? [] : PesertaMusyawarah::find()->select('jamaah_id')->where(['musyawarah_id' => $agenda->id])->column();
        $participantIds = $existing;
        $error = null;
        $request = Yii::$app->request;
        if ($request->isPost) {
            $post = $request->post();
            foreach (array_intersect_key($post, $data) as $field => $value) {
                $data[$field] = is_scalar($value) ? (string) $value : null;
            }
            try {
                $participantIds = $this->participantInput($post);
                $saved = $creating
                    ? MusyawarahService::create($post, $participantIds)
                    : MusyawarahService::update($agenda->id, $post, $participantIds);
                return $this->ok($creating ? 'Agenda berhasil ditambahkan.' : 'Perubahan agenda berhasil disimpan.',
                    ['sekretaris/view', 'id' => $saved->id]);
            } catch (HttpException $exception) {
                throw $exception;
            } catch (UserException $exception) {
                $error = $exception->getMessage();
            }
        }

        $territories = TerritoryOptions::forActiveRole();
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

        return $this->render('form', compact('agenda', 'levels', 'data', 'territories', 'selected', 'error'));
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
        if (!TerritoryDirectory::isId($id)) {
            throw new NotFoundHttpException('Agenda musyawarah tidak ditemukan.');
        }
        return ScopeAccess::requireRecord(Musyawarah::findOne((string) $id));
    }

    public function actionView($id){$m=$this->agenda($id);
        $not=NotulensiMusyawarah::findOne(['musyawarah_id'=>$m->id]);$peserta=PesertaMusyawarah::find()->with('jamaah')->where(['musyawarah_id'=>$m->id])->all();
        return $this->render('view',['m'=>$m,'not'=>$not,'peserta'=>$peserta,'editable'=>MusyawarahService::canEdit($m->tingkat_wilayah,$m->status_musyawarah,MusyawarahService::levels())]);
    }
    public function actionNotulensi($id){$this->onlyPost();try{MusyawarahService::saveDraft($id,Yii::$app->request->post('pembahasan'),Yii::$app->request->post('keputusan'),Yii::$app->request->post('rencana_tindak_lanjut'));return $this->ok('Draf notulensi tersimpan.',['sekretaris/view','id'=>$id]);}catch(\Throwable $e){return $this->handle($e,['sekretaris/view','id'=>$id]);}}
    public function actionApprove($id){$this->onlyPost();try{MusyawarahService::approveAndQueue($id);return $this->ok('Notulensi disahkan. Pesan masuk antrean WhatsApp.',['sekretaris/view','id'=>$id]);}catch(\Throwable $e){return $this->handle($e,['sekretaris/view','id'=>$id]);}}
    public function actionAttendance($id,$participantId){$this->onlyPost();$m=ScopeAccess::requireRecord(Musyawarah::findOne($id));$p=PesertaMusyawarah::findOne(['id'=>$participantId,'musyawarah_id'=>$m->id]);if(!$p)throw new \yii\web\NotFoundHttpException();
        $status=Yii::$app->request->post('status');if(!in_array($status,['HADIR','IZIN','ALPA'],true))throw new \yii\web\BadRequestHttpException('Status tidak sesuai.');
        $p->status_kehadiran=$status;$p->waktu_presensi=$status==='HADIR'?date('Y-m-d H:i:s'):null;
        if(!$p->save())Yii::$app->session->setFlash('danger',json_encode($p->errors));return $this->redirect(['sekretaris/view','id'=>$id]);
    }
    public function actionInvite($id){$this->onlyPost();$m=ScopeAccess::requireRecord(Musyawarah::findOne($id));
        foreach(PesertaMusyawarah::find()->with('jamaah')->where(['musyawarah_id'=>$m->id])->each() as $p){
            if($p->jamaah && $p->jamaah->no_telepon)WaGatewayService::enqueue($p->jamaah_id,'WA_REMINDER',$p->jamaah->no_telepon,
                "*UNDANGAN MUSYAWARAH*\n{$m->judul_musyawarah}\n{$m->waktu_mulai}\nTempat: {$m->lokasi_tempat}",'invite-'.$m->id.'-j-'.$p->jamaah_id);
        }
        return $this->ok('Undangan diantrekan untuk pengiriman.',['sekretaris/view','id'=>$id]);
    }
}
