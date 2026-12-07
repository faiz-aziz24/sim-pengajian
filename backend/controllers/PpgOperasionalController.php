<?php

namespace backend\controllers;

use backend\models\{JamaahOptions, ServerDataTable};
use common\models\{Jamaah, Kelompok, OperatorRoles, PpgJurnalKbm, PpgKelas, PpgKurikulum, PpgPeriode};
use common\services\{PpgAksesKelas, PpgKelasService, PpgMatriksService, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\data\Pagination;
use yii\db\{Expression, IntegrityException, Query};
use yii\web\{BadRequestHttpException, ConflictHttpException, ForbiddenHttpException, HttpException, NotFoundHttpException, Response};

class PpgOperasionalController extends BaseController
{
    private ?OperatorRoles $role = null;

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $this->role = PpgAksesKelas::role();
        if (!$this->role && !PpgAksesKelas::hasAssignment()) {
            throw new ForbiddenHttpException('Kelas PPG tersedia bagi pengampu yang ditugaskan dan operator Kurikulum.');
        }
        return true;
    }

    public function actionIndex($periode = null)
    {
        $period = $this->period($periode);
        $periods = [];
        foreach (PpgPeriode::find()->orderBy(['is_active' => SORT_DESC, 'mulai' => SORT_DESC, 'id' => SORT_DESC])->all() as $item) {
            $periods[$item->id] = $item->label . ($item->is_active ? ' · Aktif' : '');
        }
        $manage = $this->role && in_array($this->role->scope_level, ['GLOBAL', 'KELOMPOK'], true);
        $global = $this->role?->scope_level === 'GLOBAL';
        $monitoring = $this->role !== null;
        return $this->render('index', compact('period', 'periods', 'manage', 'global', 'monitoring'));
    }

    public function actionData($periode = null)
    {
        $period = $this->period($periode);
        $query = PpgAksesKelas::visible($this->role)->andWhere(['c.periode_id' => $period?->id])
            ->innerJoin(['j' => 'mst_ppg_jenjang'], 'j.kode=c.jenjang_kode')
            ->innerJoin(['k' => 'kelompok'], 'k.id=c.kelompok_id')
            ->leftJoin(['w' => 'jamaah'], 'w.id=c.wali_id')
            ->leftJoin(['m' => 'jamaah'], 'm.id=c.muballigh_id');
        $page = ServerDataTable::page($query, [
            'id' => 'c.id', 'jenjang' => 'j.nama', 'kelompok' => 'k.nama_kelompok',
            'wali' => 'w.nama_lengkap', 'muballigh' => 'm.nama_lengkap',
            'jumlah' => new Expression('(SELECT COUNT(*) FROM {{ppg_anggota_kelas}} a WHERE a.kelas_id=c.id)'),
        ]);
        foreach ($page['data'] as &$row) {
            $row['actions'] = \yii\helpers\Html::a('Buka Kelas', ['ppg-operasional/kelas', 'id' => $row['id']], ['class' => 'btn btn-sm btn-outline-primary']);
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionPeriode()
    {
        PpgAksesKelas::requireGlobal($this->role);
        $periods = PpgPeriode::find()->orderBy(['mulai' => SORT_DESC, 'semester' => SORT_DESC])->all();
        $versions = PpgKurikulum::find()->select(['kode_versi', 'id'])->indexBy('id')->column();
        return $this->render('periode', compact('periods', 'versions'));
    }

    public function actionPeriodeForm($id = null)
    {
        PpgAksesKelas::requireGlobal($this->role);
        $model = $id === null ? new PpgPeriode(['semester' => 1]) : $this->period($id);
        $versions = PpgKurikulum::find()->where(['status' => 'TERBIT'])->select(['judul', 'id'])->orderBy(['id' => SORT_DESC])->indexBy('id')->column();
        $editable = $model->isNewRecord || !PpgKelas::find()->where(['periode_id' => $model->id])->exists();
        if (Yii::$app->request->isPost) {
            if (!$editable) {
                throw new ForbiddenHttpException('Periode yang sudah memiliki kelas memakai pengaturan yang tersimpan.');
            }
            $this->assign($model, ['tahun_ajaran', 'semester', 'kurikulum_id', 'mulai', 'selesai']);
            if ($model->validate()) {
                try {
                    Yii::$app->db->transaction(function () use ($model) {
                        if (!$model->isNewRecord) {
                            PpgKelasService::lockPeriod($model->id);
                            if (PpgKelas::find()->where(['periode_id' => $model->id])->exists()) {
                                throw new UserException('Periode ini sudah memiliki kelas.');
                            }
                        }
                        PpgKelasService::lockPublished($model->kurikulum_id);
                        if (!$model->save(false)) {
                            throw new UserException('Periode tidak dapat disimpan.');
                        }
                    });
                    return $this->ok('Periode PPG disimpan.', ['ppg-operasional/periode']);
                } catch (IntegrityException $exception) {
                    $model->addError('tahun_ajaran', 'Tahun ajaran dan semester tersebut sudah terdaftar.');
                } catch (UserException $exception) {
                    $model->addError('kurikulum_id', $exception->getMessage());
                }
            }
        }
        return $this->render('periode-form', compact('model', 'versions', 'editable'));
    }

    public function actionAktifkanPeriode($id)
    {
        $this->onlyPost();
        PpgAksesKelas::requireGlobal($this->role);
        $period = $this->period($id);
        return $this->mutate(['ppg-operasional/periode'], 'Periode PPG diaktifkan.', function () use ($period) {
            Yii::$app->db->transaction(function () use ($period) {
                $periods = PpgPeriode::findBySql('SELECT * FROM {{ppg_periode}} ORDER BY id FOR UPDATE')->indexBy('id')->all();
                $current = $periods[$period->id] ?? throw new NotFoundHttpException('Periode PPG tidak ditemukan.');
                if ($current->is_active) {
                    return;
                }
                PpgKelasService::lockPublished($current->kurikulum_id);
                foreach ($periods as $other) {
                    if ($other->is_active) {
                        $other->updateAttributes(['is_active' => 0]);
                    }
                }
                $current->is_active = 1;
                if (!$current->save(false, ['is_active'])) {
                    throw new UserException('Periode tidak dapat diaktifkan.');
                }
            });
        });
    }

    public function actionKelasForm($id = null)
    {
        $source = $id === null ? null : PpgAksesKelas::find($id, $this->role);
        $period = $source?->periode ?? PpgPeriode::findOne(['is_active' => 1]);
        if (!$period || !$period->is_active) {
            return $this->handle(new UserException('Aktifkan periode PPG sebelum mengelola kelas.'), ['ppg-operasional/index']);
        }
        $global = $this->role?->scope_level === 'GLOBAL';
        $groups = Kelompok::find()->select(['nama_kelompok', 'id'])->orderBy(['nama_kelompok' => SORT_ASC, 'id' => SORT_ASC]);
        if (!$global && $this->role?->scope_level === 'KELOMPOK') {
            $groups->where(['id' => $this->role->kelompok_id]);
        } elseif (!$global) {
            throw new ForbiddenHttpException('Kelas dikelola oleh operator Kurikulum Kelompok atau Superadmin.');
        }
        if ($source && !PpgAksesKelas::manages($source->kelompok_id, $this->role)) {
            throw new ForbiddenHttpException('Kelas berada di luar kelompok yang dapat dikelola.');
        }
        $groupOptions = $groups->indexBy('id')->column();
        $model = $source ?? new PpgKelas(['periode_id' => $period->id, 'kelompok_id' => $global ? null : $this->role->kelompok_id]);
        $levels = $this->options('mst_ppg_jenjang', 'nama', 'kode', 'urutan');
        if (Yii::$app->request->isPost) {
            $fields = ['wali_id', 'muballigh_id'];
            if (!$source) {
                $fields[] = 'jenjang_kode';
                if ($global) {
                    $fields[] = 'kelompok_id';
                }
            }
            $this->assign($model, $fields);
            if ($model->validate()) {
                try {
                    PpgKelasService::saveClass($model, $this->role);
                    return $this->ok('Kelas PPG disimpan.', ['ppg-operasional/kelas', 'id' => $model->id]);
                } catch (IntegrityException) {
                    $model->addError('jenjang_kode', 'Jenjang ini sudah mempunyai kelas pada kelompok dan semester tersebut.');
                } catch (UserException $exception) {
                    if ($exception instanceof HttpException) {
                        throw $exception;
                    }
                    $model->addError('wali_id', $exception->getMessage());
                }
            }
        }
        $staff = Jamaah::find()->select(['nama_lengkap', 'id'])->where(['id' => array_filter([$model->wali_id, $model->muballigh_id]),
            'kelompok_id' => $model->kelompok_id])->indexBy('id')->column();
        return $this->render('kelas-form', compact('model', 'source', 'period', 'groupOptions', 'levels', 'staff', 'global'));
    }

    public function actionKelas($id)
    {
        $class = PpgAksesKelas::find($id, $this->role);
        $active = (bool) $class->periode->is_active;
        $manage = $active && PpgAksesKelas::manages($class->kelompok_id, $this->role);
        $teach = $active && PpgAksesKelas::teaches($class, $this->role);
        $refresh = $manage && !PpgKelasService::hasActivities($class->id);
        $label = $this->classLabel($class);
        $members = PpgMatriksService::rows($class)->all();
        $staff = Jamaah::find()->select(['nama_lengkap', 'id'])->where(['id' => array_filter([$class->wali_id, $class->muballigh_id])])
            ->indexBy('id')->column();
        $counts = [];
        foreach (['target' => 'ppg_target_kelas', 'indikator' => 'ppg_indikator_kelas'] as $key => $table) {
            $counts[$key] = (int) (new Query())->from($table)->where(['kelas_id' => $id])->count();
        }
        $membersWithValues = (new Query())->select('anggota_id')->from('ppg_progres_individu')->where(['kelas_id' => $id])
            ->union((new Query())->select('anggota_id')->from('ppg_nilai_prestasi')->where(['kelas_id' => $id]))
            ->union((new Query())->select('anggota_id')->from('ppg_catatan_rapor')->where(['kelas_id' => $id]))->column();
        $protected = array_fill_keys($membersWithValues, true);
        return $this->render('kelas', compact('class', 'active', 'manage', 'teach', 'refresh', 'label', 'members', 'staff', 'counts', 'protected'));
    }

    public function actionJamaahOptions($kelompok = null, $kelas = null)
    {
        if ($kelas !== null) {
            $class = PpgAksesKelas::find($kelas, $this->role);
            $kelompok = $class->kelompok_id;
        }
        if (!TerritoryDirectory::isId($kelompok) || !PpgAksesKelas::manages($kelompok, $this->role)
            || !Kelompok::find()->where(['id' => $kelompok])->exists()) {
            throw new ForbiddenHttpException('Pilihan jamaah berada di luar cakupan kelompok.');
        }
        $query = TerritoryDirectory::jamaah('KELOMPOK', ['kelompok_id' => $kelompok])
            ->andWhere(['jamaah.is_active' => 1, 'jamaah.status_jamaah' => 'AKTIF']);
        if ($kelas !== null) {
            $query->andWhere(['jamaah.status_pernikahan' => 'BELUM_MENIKAH'])
                ->andWhere(['not in', 'jamaah.id', (new Query())->select('jamaah_id')->from('ppg_anggota_kelas')
                    ->where(['periode_id' => $class->periode_id])]);
        }
        return $this->asJson(JamaahOptions::page($query));
    }

    public function actionPlot($id)
    {
        $this->onlyPost();
        $class = PpgAksesKelas::find($id, $this->role);
        $people = Yii::$app->request->post('jamaah', []);
        if (!is_array($people) || !$people || count($people) > 250 || array_filter($people, static fn ($person) => !TerritoryDirectory::isId($person))) {
            throw new BadRequestHttpException('Pilih satu atau beberapa jamaah yang sah.');
        }
        return $this->mutate($this->classRoute($class), 'Plotting peserta disimpan.',
            fn () => PpgKelasService::addMembers($class, array_unique($people), $this->role));
    }

    public function actionKeluarkan($id, $anggota)
    {
        $this->onlyPost();
        $class = PpgAksesKelas::find($id, $this->role);
        if (!TerritoryDirectory::isId($anggota)) {
            throw new NotFoundHttpException('Anggota kelas tidak ditemukan.');
        }
        return $this->mutate($this->classRoute($class), 'Anggota dikeluarkan dari kelas.',
            fn () => PpgKelasService::removeMember($class, $anggota, $this->role));
    }

    public function actionAmbilAcuan($id)
    {
        $this->onlyPost();
        $class = PpgAksesKelas::find($id, $this->role);
        return $this->mutate($this->classRoute($class), 'Acuan target dan indikator kelas diperbarui.',
            fn () => PpgKelasService::refresh($class, $this->role));
    }

    public function actionJurnal($id)
    {
        $class = PpgAksesKelas::find($id, $this->role);
        $label = $this->classLabel($class);
        $canWrite = $class->periode->is_active && PpgAksesKelas::teaches($class, $this->role);
        $query = (new Query())->from(['j' => 'ppg_jurnal_kbm'])->where(['j.kelas_id' => $class->id])
            ->leftJoin(['t' => 'ppg_target_kelas'], 't.id=j.target_kelas_id')->innerJoin(['a' => 'jamaah'], 'a.id=j.dicatat_oleh')
            ->select(['j.*', 'target' => 't.judul', 'pengisi' => 'a.nama_lengkap'])->orderBy(['j.mulai' => SORT_DESC, 'j.id' => SORT_DESC]);
        $pages = new Pagination(['totalCount' => (int) $query->count(), 'defaultPageSize' => 20, 'pageSizeLimit' => false]);
        $rows = $query->offset($pages->offset)->limit($pages->limit)->all();
        return $this->render('jurnal', compact('class', 'label', 'canWrite', 'rows', 'pages'));
    }

    public function actionJurnalForm($id, $catatan = null)
    {
        $class = PpgAksesKelas::find($id, $this->role);
        if (!$class->periode->is_active || !PpgAksesKelas::teaches($class, $this->role)) {
            throw new ForbiddenHttpException('Jurnal hanya dapat diubah oleh pengampu atau pengelola periode aktif.');
        }
        if ($catatan !== null && !TerritoryDirectory::isId($catatan)) {
            throw new NotFoundHttpException('Jurnal tidak ditemukan.');
        }
        $period = $class->periode;
        $start = max($period->mulai, min($period->selesai, date('Y-m-d')));
        $model = $catatan === null ? new PpgJurnalKbm(['frekuensi' => 'HARIAN', 'mulai' => $start, 'selesai' => $start])
            : PpgJurnalKbm::findOne(['id' => $catatan, 'kelas_id' => $class->id]);
        if (!$model) {
            throw new NotFoundHttpException('Jurnal tidak ditemukan pada kelas ini.');
        }
        if (Yii::$app->request->isPost) {
            $this->assign($model, ['target_kelas_id', 'kegiatan', 'frekuensi', 'mulai', 'selesai', 'jpl', 'materi_disampaikan', 'catatan']);
            if ($model->validate()) {
                try {
                    PpgKelasService::saveJournal($class, $model, $this->role);
                    return $this->ok('Jurnal KBM disimpan.', ['ppg-operasional/jurnal', 'id' => $id]);
                } catch (UserException $exception) {
                    if ($exception instanceof HttpException) {
                        throw $exception;
                    }
                    $model->addError('materi_disampaikan', $exception->getMessage());
                }
            }
        }
        $targets = $targetOptions = [];
        foreach ((new Query())->from('ppg_target_kelas')->where(['kelas_id' => $class->id])
            ->orderBy(['komponen_kode' => SORT_ASC, 'judul' => SORT_ASC])->all() as $target) {
            $targets[$target['id']] = $target['judul'] . ' · ' . str_replace('_', ' ', $target['komponen_kode']);
            $targetOptions[$target['id']] = ['data-capaian' => $target['target_capaian'], 'data-strategi' => $target['strategi_penyampaian']];
        }
        $label = $this->classLabel($class);
        return $this->render('jurnal-form', compact('class', 'model', 'label', 'targets', 'targetOptions', 'period'));
    }

    public function actionMatriks($id, string $mode = 'nilai', $filter = null)
    {
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        $class = PpgAksesKelas::find($id, $this->role);
        $choices = $this->matrixModes($mode);
        $filter = is_string($filter) && isset($choices[$filter]) ? $filter : array_key_first($choices);
        $canWrite = $class->periode->is_active && PpgAksesKelas::teaches($class, $this->role);
        $label = $this->classLabel($class);
        $queryRows = PpgMatriksService::rows($class);
        $queryColumns = PpgMatriksService::columns($class, $mode, $filter);
        $rowsPage = new Pagination(['totalCount' => (int) $queryRows->count(), 'defaultPageSize' => 20, 'pageSizeLimit' => false, 'pageParam' => 'siswa']);
        $columnsPage = new Pagination(['totalCount' => (int) $queryColumns->count(), 'defaultPageSize' => 16, 'pageSizeLimit' => false, 'pageParam' => 'butir']);
        $rows = $queryRows->offset($rowsPage->offset)->limit($rowsPage->limit)->all();
        $columns = $queryColumns->offset($columnsPage->offset)->limit($columnsPage->limit)->all();
        $values = PpgMatriksService::values($class->id, $mode, array_column($rows, 'id'), array_column($columns, 'id'));
        $scale = PpgMatriksService::choices($mode);
        return $this->render('matriks', compact('class', 'mode', 'canWrite', 'label', 'filter', 'choices', 'rows', 'columns', 'values',
            'rowsPage', 'columnsPage', 'scale'));
    }

    public function actionSimpanMatriks($id, string $mode)
    {
        $this->onlyPost();
        $class = PpgAksesKelas::find($id, $this->role);
        $this->matrixModes($mode);
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        if (!PpgAksesKelas::teaches($class, $this->role)) {
            throw new ForbiddenHttpException('Anda tidak ditugaskan sebagai pengampu kelas ini.');
        }
        try {
            $count = PpgMatriksService::save($class, $mode, Yii::$app->request->post('perubahan'), $this->role);
            return $this->asJson(['message' => $count ? "$count perubahan disimpan." : 'Matriks sudah tersimpan.']);
        } catch (UserException $exception) {
            if ($exception instanceof HttpException && !$exception instanceof ConflictHttpException) {
                throw $exception;
            }
            Yii::$app->response->setStatusCode($exception instanceof ConflictHttpException ? 409 : 422);
            return $this->asJson(['message' => $exception->getMessage()]);
        }
    }

    private function options(string $table, string $label, string $key, string $order): array
    {
        return (new Query())->from($table)->select([$label, $key])->orderBy($order)->indexBy($key)->column();
    }

    private function matrixModes(string $mode): array
    {
        return match ($mode) {
            'nilai' => $this->options('mst_ppg_domain_rapor', 'nama', 'kode', 'urutan'),
            'progres' => PpgKelasService::PROGRES_KOMPONEN,
            default => throw new NotFoundHttpException('Jenis matriks tidak ditemukan.'),
        };
    }

    private function period($id): ?PpgPeriode
    {
        if ($id === null || $id === '') {
            return PpgPeriode::find()->orderBy(['is_active' => SORT_DESC, 'mulai' => SORT_DESC, 'id' => SORT_DESC])->one();
        }
        $period = TerritoryDirectory::isId($id) ? PpgPeriode::findOne($id) : null;
        return $period ?? throw new NotFoundHttpException('Periode PPG tidak ditemukan.');
    }

    private function classLabel(PpgKelas $class): string
    {
        return (string) (new Query())->from('mst_ppg_jenjang')->select('nama')->where(['kode' => $class->jenjang_kode])->scalar();
    }

    private function classRoute(PpgKelas $class): array
    {
        return ['ppg-operasional/kelas', 'id' => $class->id];
    }

    private function assign($model, array $fields): void
    {
        $values = array_intersect_key(Yii::$app->request->post(), array_fill_keys($fields, true));
        foreach ($values as $field => $value) {
            if (!is_scalar($value)) {
                throw new BadRequestHttpException('Format isian tidak valid.');
            }
            $trimmed = trim((string) $value);
            $model->$field = $trimmed === '' ? null : $trimmed;
        }
    }

    private function mutate(array $route, string $message, callable $function): Response
    {
        try {
            $function();
            return $this->ok($message, $route);
        } catch (IntegrityException) {
            return $this->handle(new UserException('Data sudah digunakan atau baru saja diperbarui. Muat ulang halaman.'), $route);
        } catch (UserException $exception) {
            if ($exception instanceof HttpException) {
                throw $exception;
            }
            return $this->handle($exception, $route);
        }
    }
}
