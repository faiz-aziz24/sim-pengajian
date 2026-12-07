<?php

namespace backend\controllers;

use backend\models\ServerDataTable;
use common\models\{PpgIndikator, PpgKurikulum, PpgMateri, PpgTarget};
use common\services\{PpgTargetService, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, IntegrityException, Query};
use yii\web\{BadRequestHttpException, ForbiddenHttpException, NotFoundHttpException};

class PpgController extends BaseController
{
    private const IDENTITY = ['kurikulum_id', 'jenjang_kode', 'semester', 'kode_target'];
    private const TITLES = [
        'target' => 'Master Target', 'indikator' => 'Indikator Rapor', 'materi' => 'Katalog Materi', 'versi' => 'Versi Kurikulum',
    ];
    private const MASTERS = [
        'indikator' => [PpgIndikator::class, [
            'kurikulum_id' => 'Versi kurikulum', 'jenjang_kode' => 'Jenjang', 'semester' => 'Semester',
            'kode_indikator' => 'Kode indikator', 'domain_kode' => 'Domain rapor', 'urutan' => 'Urutan dalam domain',
            'indikator' => 'Indikator yang diamati', 'metode_penilaian' => 'Metode penilaian', 'catatan_rubrik' => 'Catatan rubrik',
        ]],
        'materi' => [PpgMateri::class, ['kode' => 'Kode materi', 'komponen_kode' => 'Komponen', 'nama' => 'Nama materi']],
        'versi' => [PpgKurikulum::class, ['kode_versi' => 'Kode versi', 'judul' => 'Judul', 'rujukan' => 'Rujukan', 'status' => 'Status']],
    ];
    private const COLUMNS = [
        'target' => ['jenjang' => 'Jenjang', 'semester' => 'Semester', 'aspek' => 'Aspek', 'kode' => 'Kode', 'materi' => 'Target',
            'cakupan' => 'Sumber', 'jpl' => 'Bobot JPL', 'status' => 'Status'],
        'indikator' => ['jenjang' => 'Jenjang', 'semester' => 'Semester', 'domain' => 'Domain',
            'urutan' => 'Urutan', 'kode' => 'Kode', 'indikator' => 'Indikator', 'metode' => 'Metode'],
        'materi' => ['aspek' => 'Aspek', 'komponen' => 'Komponen', 'id_kode' => 'Kode', 'nama' => 'Materi'],
        'versi' => ['kode' => 'Kode', 'judul' => 'Judul', 'rujukan' => 'Rujukan', 'status' => 'Status'],
    ];

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        ScopeAccess::requireRole('KURIKULUM');
        return true;
    }

    public function actionIndex($bagian = 'target')
    {
        [$role, $context, $global] = $this->access();
        $columns = $this->columns($bagian);
        $versions = $this->versions();
        $lists = $this->lists($versions);
        $selected = $this->selected($versions, $lists['jenjang_kode']);
        $version = $versions[$selected['versi']] ?? null;
        $canAdd = $bagian === 'target'
            ? PpgTargetService::canWrite($role) && $version && $version['status'] !== 'ARSIP'
            : $global && ($bagian !== 'indikator' || ($version && $version['status'] !== 'ARSIP'));
        return $this->render('index', compact('bagian', 'columns', 'versions', 'selected', 'version', 'canAdd', 'role', 'context', 'lists')
            + ['tabs' => self::TITLES]);
    }

    public function actionData($bagian = 'target')
    {
        [$role, $context, $global] = $this->access();
        $this->columns($bagian);
        $versions = $this->versions();
        $selected = $this->selected($versions, $this->lists($versions)['jenjang_kode']);
        $criteria = ['kurikulum_id' => $selected['versi']];
        if ($selected['jenjang'] !== '') {
            $criteria['jenjang_kode'] = $selected['jenjang'];
        }
        if ($selected['semester'] !== '') {
            $criteria['semester'] = $selected['semester'];
        }

        [$query, $select] = match ($bagian) {
            'target' => [
                PpgTargetService::effectiveTargets($context, $criteria)
                    ->innerJoin(['j' => 'mst_ppg_jenjang'], 'j.kode=t.jenjang_kode')
                    ->innerJoin(['m' => 'mst_ppg_materi'], 'm.kode=t.materi_kode')
                    ->innerJoin(['k' => 'mst_ppg_komponen'], 'k.kode=m.komponen_kode'),
                ['id' => 't.id', 'jenjang' => 'j.nama', 'semester' => 't.semester', 'aspek' => 'k.aspek_kode', 'kode' => 't.kode_target',
                    'materi' => 't.judul', 'cakupan' => 't.cakupan',
                    'jpl' => new Expression("CASE t.basis_jpl WHEN 'PER_MINGGU' THEN CONCAT(t.bobot_jpl, ' / minggu')
                        WHEN 'PER_SEMESTER' THEN CONCAT(t.bobot_jpl, ' / semester') END"),
                    'status' => new Expression("IF(t.is_active = 1, 'Aktif', 'Nonaktif')")],
            ],
            'indikator' => [
                (new Query())->from(['i' => 'mst_indikator_prestasi'])->where($criteria)
                    ->innerJoin(['j' => 'mst_ppg_jenjang'], 'j.kode=i.jenjang_kode')
                    ->innerJoin(['d' => 'mst_ppg_domain_rapor'], 'd.kode=i.domain_kode'),
                ['id' => 'i.id', 'jenjang' => 'j.nama', 'semester' => 'i.semester', 'domain' => 'd.nama', 'urutan' => 'i.urutan',
                    'kode' => 'i.kode_indikator', 'indikator' => 'i.indikator', 'metode' => 'i.metode_penilaian'],
            ],
            'materi' => [
                (new Query())->from(['m' => 'mst_ppg_materi'])->innerJoin(['k' => 'mst_ppg_komponen'], 'k.kode=m.komponen_kode'),
                ['id' => 'm.kode', 'aspek' => 'k.aspek_kode', 'komponen' => 'k.nama', 'id_kode' => 'm.kode', 'nama' => 'm.nama'],
            ],
            'versi' => [
                (new Query())->from(['v' => 'mst_ppg_kurikulum']),
                ['id' => 'v.id', 'kode' => 'v.kode_versi', 'judul' => 'v.judul', 'rujukan' => 'v.rujukan', 'status' => 'v.status'],
            ],
        };
        $editableVersion = isset($versions[$selected['versi']]) && $versions[$selected['versi']]['status'] !== 'ARSIP';
        $page = ServerDataTable::page($query, $select);
        foreach ($page['data'] as &$row) {
            $owner = $bagian === 'target' && $context['level'] === $row['cakupan'];
            $editable = $bagian === 'target'
                ? $owner && $editableVersion && PpgTargetService::canWrite($role)
                : $global && ($bagian !== 'indikator' || $editableVersion);
            $adapt = $bagian === 'target' && !$owner && $editableVersion && PpgTargetService::canWrite($role);
            $row['actions'] = $this->renderPartial('_actions', [
                'bagian' => $bagian, 'id' => $row['id'], 'selected' => $selected, 'editable' => $editable, 'adapt' => $adapt,
            ]);
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionTargetForm($id = null, $sesuaikan = null)
    {
        [$role, $context] = $this->access();
        $source = $id === null ? null : PpgTargetService::visibleTarget($id, $context);
        $copy = $source !== null && $sesuaikan === '1';
        $owner = $source && PpgTargetService::owns($source, $context);
        if ((!$source || $copy) && (!PpgTargetService::canWrite($role) || ($copy && $owner))) {
            throw new ForbiddenHttpException('Target hanya dapat diubah sesuai cakupan akun.');
        }

        $versions = $this->versions();
        $lists = $this->lists($versions);
        $selected = $this->selected($versions, $lists['jenjang_kode']);
        $fields = (new PpgTarget())->attributeLabels();
        $model = $source && !$copy ? $source : new PpgTarget($source
            ? $source->getAttributes(array_keys($fields))
            : ['kurikulum_id' => $selected['versi'], 'jenjang_kode' => $selected['jenjang'],
                'semester' => $selected['semester'] ?: 1, 'is_active' => 1]);
        if ($model->isNewRecord) {
            PpgTargetService::setOwner($model, $context);
        }

        $editableVersion = isset($versions[$model->kurikulum_id]) && $versions[$model->kurikulum_id]['status'] !== 'ARSIP';
        $editable = PpgTargetService::canWrite($role) && ($model->isNewRecord || $owner)
            && (($model->isNewRecord && !$copy) || $editableVersion);
        if ($copy && !$editable) {
            throw new ForbiddenHttpException('Target pada versi arsip hanya dapat dilihat.');
        }
        $details = $source ? PpgTargetService::details($source->id) : [];
        if (Yii::$app->request->isPost) {
            if (!$editable) {
                throw new ForbiddenHttpException('Target ini hanya dapat dilihat.');
            }
            $this->assign($model, $source ? array_diff(array_keys($fields), self::IDENTITY) : array_keys($fields));
            try {
                $details = PpgTargetService::detailInput(Yii::$app->request->post('rincian', []));
                $rows = PpgTargetService::normalizeDetails($details);
                if ($model->validate()) {
                    if (($model->bobot_jpl === null) !== ($model->basis_jpl === null)) {
                        throw new UserException('Isi bobot dan basis JPL bersama, atau kosongkan keduanya.');
                    }
                    PpgTargetService::saveTarget($model, $rows, $context);
                    return $this->ok('Target PPG disimpan.', $this->returnRoute('target', $model));
                }
            } catch (IntegrityException $exception) {
                $this->integrityError($model, $exception, 'Kode target ini sudah ada untuk jenjang, semester, dan cakupan tersebut.');
            } catch (UserException $exception) {
                $model->addError('judul', $exception->getMessage());
            }
        }

        $lists['materi_kode'] = $this->materials();
        $lists['is_active'] = [1 => 'Aktif', 0 => 'Nonaktif'];
        $lists['basis_jpl'] = PpgTarget::BASIS_JPL;
        $bagian = 'target';
        $locked = $source ? self::IDENTITY : [];
        return $this->render('form', compact('bagian', 'model', 'fields', 'lists', 'details', 'editable', 'source', 'copy', 'locked', 'selected')
            + ['title' => $copy ? 'Sesuaikan Target PPG' : ($editable ? ($source ? 'Edit Target PPG' : 'Tambah Target PPG') : 'Target PPG')]);
    }

    public function actionTargetDelete($id)
    {
        $this->onlyPost();
        [$role, $context] = $this->access();
        $target = PpgTargetService::visibleTarget($id, $context);
        if (!PpgTargetService::canWrite($role) || !PpgTargetService::owns($target, $context)) {
            throw new ForbiddenHttpException('Target hanya dapat dihapus oleh pengelola cakupannya.');
        }
        $route = $this->returnRoute('target', $target);
        try {
            PpgTargetService::deleteTarget($target, $context);
            return $this->ok('Target PPG dihapus.', $route);
        } catch (UserException $exception) {
            if ($exception instanceof \yii\web\HttpException) {
                throw $exception;
            }
            return $this->handle($exception, $route);
        }
    }

    public function actionMasterForm($bagian, $id = null)
    {
        [, , $global] = $this->access();
        [$class, $fields] = $this->master($bagian);
        $versions = $this->versions();
        $lists = $this->lists($versions);
        $selected = $this->selected($versions, $lists['jenjang_kode']);
        $source = $id === null ? null : $this->findMaster($bagian, $id);
        if (!$global && !$source) {
            throw new ForbiddenHttpException('Master ini dikelola oleh Superadmin Global.');
        }

        $model = $source ?? new $class(match ($bagian) {
            'indikator' => ['kurikulum_id' => $selected['versi'], 'jenjang_kode' => $selected['jenjang'],
                'semester' => $selected['semester'] ?: 1, 'urutan' => 1],
            'versi' => ['status' => 'DRAF'],
            default => [],
        });
        $editable = $global && ($bagian !== 'indikator' || !$source || $versions[$model->kurikulum_id]['status'] !== 'ARSIP');
        $locked = $source ? match ($bagian) {
            'materi' => ['kode'], 'versi' => ['kode_versi'], default => ['kurikulum_id', 'jenjang_kode', 'semester', 'kode_indikator'],
        } : [];
        if (Yii::$app->request->isPost) {
            if (!$editable) {
                throw new ForbiddenHttpException('Data ini hanya dapat dilihat.');
            }
            $this->assign($model, array_diff(array_keys($fields), $locked));
            if ($model->validate()) {
                try {
                    $this->saveMaster($model);
                    return $this->ok(self::TITLES[$bagian] . ' disimpan.', $this->returnRoute($bagian, $model));
                } catch (IntegrityException $exception) {
                    $this->integrityError($model, $exception, 'Kode atau urutan tersebut sudah digunakan.');
                } catch (UserException $exception) {
                    $model->addError(array_key_first($fields), $exception->getMessage());
                }
            }
        }
        $lists['komponen_kode'] = $this->options('mst_ppg_komponen', 'nama', 'kode', ['aspek_kode' => SORT_ASC, 'nama' => SORT_ASC]);
        $lists['domain_kode'] = $this->options('mst_ppg_domain_rapor', 'nama', 'kode', ['urutan' => SORT_ASC]);
        $lists['metode_penilaian'] = PpgIndikator::METODE;
        $lists['status'] = PpgKurikulum::STATUS;
        $title = ($editable ? ($source ? 'Edit ' : 'Tambah ') : '') . self::TITLES[$bagian];
        return $this->render('form', compact('bagian', 'model', 'fields', 'lists', 'editable', 'source', 'title', 'locked', 'selected')
            + ['details' => [], 'copy' => false]);
    }

    public function actionMasterDelete($bagian, $id)
    {
        $this->onlyPost();
        [, , $global] = $this->access();
        if (!$global || $bagian === 'versi') {
            throw new ForbiddenHttpException('Data ini tidak dapat dihapus dari cakupan ini.');
        }
        $model = $this->findMaster($bagian, $id);
        $route = $this->returnRoute($bagian, $model);
        try {
            Yii::$app->db->transaction(function () use ($model) {
                if ($model instanceof PpgIndikator) {
                    PpgTargetService::requireEditableVersion($model->kurikulum_id);
                }
                if (!$model->delete()) {
                    throw new UserException('Data sudah dihapus atau tidak dapat dihapus.');
                }
            });
        } catch (IntegrityException) {
            return $this->handle(new UserException('Materi masih digunakan pada Master Target.'), $route);
        } catch (UserException $exception) {
            return $this->handle($exception, $route);
        }
        return $this->ok('Data PPG dihapus.', $route);
    }

    private function saveMaster($model): void
    {
        Yii::$app->db->transaction(function () use ($model) {
            if ($model instanceof PpgIndikator) {
                PpgTargetService::requireEditableVersion($model->kurikulum_id);
                PpgTargetService::requireSemester($model->kurikulum_id, $model->jenjang_kode, $model->semester);
            }
            $newVersion = $model instanceof PpgKurikulum && $model->isNewRecord;
            if (!$model->save(false)) {
                throw new UserException('Data PPG tidak dapat disimpan.');
            }
            if ($newVersion) {
                Yii::$app->db->createCommand('INSERT INTO {{mst_ppg_jenjang_semester}} (kurikulum_id, jenjang_kode, semester)
                    SELECT :id, j.kode, s.semester FROM {{mst_ppg_jenjang}} j
                    CROSS JOIN (SELECT 1 AS semester UNION ALL SELECT 2) s', [':id' => $model->id])->execute();
            }
        });
    }

    private function assign($model, array $fields): void
    {
        $post = Yii::$app->request->post();
        foreach (array_intersect_key($post, array_fill_keys($fields, true)) as $field => $value) {
            if (!is_scalar($value)) {
                throw new BadRequestHttpException('Format isian tidak valid.');
            }
            $value = trim((string) $value);
            $model->$field = $value === '' ? null : $value;
        }
    }

    private function access(): array
    {
        $role = ScopeAccess::requireRole('KURIKULUM');
        return [$role, PpgTargetService::context($role), $role->scope_level === 'GLOBAL' && $role->role_type === 'SUPERADMIN'];
    }

    private function selected(array $versions, array $levels): array
    {
        $request = Yii::$app->request;
        $version = $request->get('versi');
        $level = $request->get('jenjang');
        $semester = $request->get('semester');
        return [
            'versi' => TerritoryDirectory::isId($version) && isset($versions[$version]) ? $version : array_key_first($versions),
            'jenjang' => is_string($level) && isset($levels[$level]) ? $level : '',
            'semester' => is_scalar($semester) && in_array((string) $semester, ['1', '2'], true) ? (string) $semester : '',
        ];
    }

    private function versions(): array
    {
        return (new Query())->from('mst_ppg_kurikulum')->select(['id', 'kode_versi', 'judul', 'status'])
            ->orderBy(new Expression("FIELD(status, 'TERBIT', 'DRAF', 'ARSIP'), id DESC"))->indexBy('id')->all();
    }

    private function lists(array $versions): array
    {
        $options = [];
        foreach ($versions as $id => $version) {
            $options[$id] = $version['kode_versi'] . ' · ' . PpgKurikulum::STATUS[$version['status']];
        }
        return [
            'kurikulum_id' => $options,
            'jenjang_kode' => $this->options('mst_ppg_jenjang', 'nama', 'kode', ['urutan' => SORT_ASC]),
            'semester' => [1 => 'Semester 1', 2 => 'Semester 2'],
        ];
    }

    private function materials(): array
    {
        return (new Query())->from(['m' => 'mst_ppg_materi'])->innerJoin(['k' => 'mst_ppg_komponen'], 'k.kode=m.komponen_kode')
            ->select(['label' => new Expression("CONCAT(k.aspek_kode, ' · ', k.nama, ' · ', m.nama)"), 'kode' => 'm.kode'])
            ->orderBy(['k.aspek_kode' => SORT_ASC, 'k.nama' => SORT_ASC, 'm.nama' => SORT_ASC])->indexBy('kode')->column();
    }

    private function options(string $table, string $label, string $key, array $order): array
    {
        return (new Query())->from($table)->select([$label, $key])->orderBy($order)->indexBy($key)->column();
    }

    private function columns(string $section): array
    {
        return self::COLUMNS[$section] ?? throw new NotFoundHttpException('Bagian PPG tidak ditemukan.');
    }

    private function master(string $section): array
    {
        return self::MASTERS[$section] ?? throw new NotFoundHttpException('Master PPG tidak ditemukan.');
    }

    private function findMaster(string $section, $id)
    {
        [$class] = $this->master($section);
        $valid = $section === 'materi'
            ? is_string($id) && preg_match('/^[A-Z0-9][A-Z0-9_-]{0,47}$/D', $id)
            : TerritoryDirectory::isId($id);
        return ($valid ? $class::findOne($id) : null) ?? throw new NotFoundHttpException('Data PPG tidak ditemukan.');
    }

    private function returnRoute(string $section, $model): array
    {
        $route = ['ppg/index', 'bagian' => $section];
        if ($model instanceof PpgTarget || $model instanceof PpgIndikator) {
            $route += ['versi' => $model->kurikulum_id, 'jenjang' => $model->jenjang_kode, 'semester' => $model->semester];
        }
        return $route;
    }

    private function integrityError($model, IntegrityException $exception, string $duplicate): void
    {
        $model->addError('id', (int) ($exception->errorInfo[1] ?? 0) === 1062
            ? $duplicate : 'Periksa kembali pilihan dan relasi data PPG.');
    }
}
