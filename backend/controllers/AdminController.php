<?php

namespace backend\controllers;

use backend\models\{AdminMaster, JamaahOptions, ServerDataTable};
use common\models\{BaseModel, Daerah, Desa, HistoriMutasiJamaah, Jamaah, Keluarga, Kelompok, OperatorRoles, RiwayatFotoJamaah};
use common\services\{FotoJamaahService, KeluargaService, OperatorRoleAccess, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, IntegrityException, Query};
use yii\validators\DateValidator;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, NotFoundHttpException, UploadedFile};

class AdminController extends BaseController
{
    private ?OperatorRoleAccess $roleAccess = null;

    public function actionIndex($entity = 'daerah')
    {
        return $this->render('index', ['entity' => $entity, 'master' => $this->master($entity)]);
    }

    public function actionData($entity)
    {
        $master = $this->master($entity);
        $class = $master['class'];
        $query = (new Query())->from(['m' => $class::tableName()]);
        $select = ['id' => 'm.id'];
        foreach (array_keys($master['columns']) as $field) {
            $select[$field] = 'm.' . $field;
            if (isset(AdminMaster::LOOKUPS[$field])) {
                [$related, $name] = AdminMaster::LOOKUPS[$field];
                $query->leftJoin([$field => $related::tableName()], "[[$field.id]] = [[m.$field]]");
                $select[$field] = $field . '.' . $name;
            }
            if ($field === 'is_active') {
                $select[$field] = new Expression("CASE [[m.$field]] WHEN 1 THEN 'Ya' WHEN 0 THEN 'Tidak' END");
            }
        }
        if ($entity === 'kelompok') {
            $query->leftJoin(['daerah_induk' => Daerah::tableName()], '[[daerah_induk.id]] = [[desa_id.daerah_id]]');
            $select['daerah_induk'] = 'daerah_induk.nama_daerah';
        }
        if ($entity === 'keluarga') {
            $select['jumlah_anggota'] = new Expression('(SELECT COUNT(*) FROM {{jamaah}} j WHERE j.keluarga_id = m.id)');
        }
        if ($entity === 'pos') {
            $query->leftJoin(['kelompok_pos' => Kelompok::tableName()], '[[kelompok_pos.id]] = [[m.kelompok_id]]');
            $query->leftJoin(['desa_pos' => Desa::tableName()], '[[desa_pos.id]] = COALESCE([[m.desa_id]], [[kelompok_pos.desa_id]])');
            $query->leftJoin(['daerah_induk' => Daerah::tableName()], '[[daerah_induk.id]] = [[desa_pos.daerah_id]]');
            $select['daerah_id'] = new Expression('COALESCE([[daerah_id.nama_daerah]], [[daerah_induk.nama_daerah]])');
        }
        if ($entity === 'role') {
            $this->roleAccess->filterList($query);
            $select['role_type'] = new Expression("REPLACE(REPLACE([[m.role_type]], '_', ' '), 'MUDA MUDI', 'MUDA-MUDI')");
            foreach (['daerah_id', 'desa_id', 'kelompok_id'] as $field) {
                [$related] = AdminMaster::LOOKUPS[$field];
                $query->leftJoin([$field => $related::tableName()], "[[$field.id]] = [[m.$field]]");
            }
            $select['wilayah'] = new Expression(
                "CASE [[m.scope_level]] WHEN 'GLOBAL' THEN 'Global' WHEN 'DAERAH' THEN [[daerah_id.nama_daerah]]
                 WHEN 'DESA' THEN [[desa_id.nama_desa]] WHEN 'KELOMPOK' THEN [[kelompok_id.nama_kelompok]] END"
            );
        }

        $page = ServerDataTable::page($query, $select);
        foreach ($page['data'] as &$row) {
            $editable = true;
            if ($entity === 'role') {
                $type = str_replace([' ', '-'], '_', $row['role_type']);
                $editable = $this->roleAccess->canManage($type, $row['scope_level']);
                $row['role_type'] = in_array($type, [...OperatorRoles::MUBALIGH_TYPES, ...OperatorRoles::AGENDA_ROLES, 'BENDAHARA', 'BENDAHARA_MUDA_MUDI'], true)
                    ? OperatorRoles::typeLabel($type) : $type;
            }
            $row['actions'] = $editable ? $this->renderPartial('_actions', ['entity' => $entity, 'id' => $row['id']]) : '—';
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionForm($entity, $id = null)
    {
        $master = $this->master($entity);
        $class = $master['class'];
        $model = $id === null ? new $class() : $this->findRecord($class, $id);
        if ($model->isNewRecord) {
            $model->loadDefaultValues();
        } elseif ($model instanceof OperatorRoles) {
            $this->roleAccess->requireAssignment($model->role_type, $model->scope_level, $model->getAttributes());
        }

        $newFamily = $model instanceof Jamaah ? $this->inlineFamily() : null;
        if (Yii::$app->request->isPost && $this->saveRecord($model, $master['fields'], $newFamily)) {
            return $this->ok($id === null ? 'Data berhasil ditambahkan.' : 'Perubahan berhasil disimpan.', ['admin/index', 'entity' => $entity]);
        }

        $parentFields = match ($entity) {
            'kelompok' => ['desa_id' => 'daerah_id'],
            'jamaah', 'role' => ['desa_id' => 'daerah_id', 'kelompok_id' => 'desa_id'],
            default => [],
        };
        $lookupFields = $master['fields'] + array_fill_keys(array_values($parentFields), true);
        $lookups = array_intersect_key(AdminMaster::LOOKUPS, $lookupFields);
        if ($entity === 'role') {
            unset($lookups['jamaah_id']);
        }
        unset($lookups['kepala_keluarga_id']);
        $options = [];
        $optionAttributes = [];
        $parentIds = [];
        foreach ($lookups as $field => [$related, $name]) {
            $query = $entity === 'role' ? $this->roleAccess->territories(array_search($field, TerritoryDirectory::FIELDS, true)) : $related::find();
            $query->orderBy([$name => SORT_ASC, 'id' => SORT_ASC]);
            $parentField = $parentFields[$field] ?? null;
            if ($parentField === null) {
                $options[$field] = $query->select($name)->indexBy('id')->column();
                continue;
            }
            $options[$field] = [];
            foreach ($query->select(['id', $name, $parentField])->asArray()->all() as $item) {
                $options[$field][$item['id']] = $item[$name];
                $optionAttributes[$field][$item['id']] = ['data-parent-id' => $item[$parentField]];
                $parentIds[$field][$item['id']] = $item[$parentField];
            }
        }
        $members = [];
        if ($model instanceof Keluarga && !$model->isNewRecord) {
            $members = $model->anggota;
            $options['kepala_keluarga_id'] = array_column($members, 'nama_lengkap', 'id');
        }

        $currentDesa = match ($entity) {
            'jamaah' => $parentIds['kelompok_id'][$model->kelompok_id] ?? null,
            'kelompok' => $model->desa_id,
            'role' => $model->scope_level === 'KELOMPOK'
                ? ($parentIds['kelompok_id'][$model->kelompok_id] ?? null) : $model->desa_id,
            default => null,
        };
        $submittedDesa = Yii::$app->request->post('desa_id');
        $selectedDesa = is_scalar($submittedDesa) ? $submittedDesa : $currentDesa;
        $submittedDaerah = Yii::$app->request->post('daerah_id');
        $selectedDaerah = is_scalar($submittedDaerah) ? $submittedDaerah : ($parentIds['desa_id'][$selectedDesa] ?? null);
        if ($entity === 'role') {
            $actorTerritory = $this->roleAccess->territory;
            $territories = [];
            foreach (TerritoryDirectory::FIELDS as $field) {
                $territories[$field] = ['options' => $options[$field], 'attributes' => $optionAttributes[$field] ?? []];
            }
            $data = [
                'daerah_id' => $selectedDaerah ?? $model->daerah_id ?? $actorTerritory['daerah_id'],
                'desa_id' => $selectedDesa ?? $actorTerritory['desa_id'],
                'kelompok_id' => $model->kelompok_id ?? $actorTerritory['kelompok_id'],
            ];
            $scopesByRole = $this->roleAccess->scopesByRole;
            return $this->render('role-form', compact('model', 'territories', 'data', 'scopesByRole'));
        }

        return $this->render('form', compact('entity', 'master', 'model', 'options', 'optionAttributes',
            'selectedDaerah', 'selectedDesa', 'members', 'newFamily'));
    }

    public function actionRoleJamaah()
    {
        $access = OperatorRoleAccess::current();
        $request = Yii::$app->request;
        $roleType = $request->get('role_type');
        $level = $request->get('scope_level');
        if (!in_array($roleType, OperatorRoles::ROLE_TYPES, true) || !is_string($level)) {
            throw new BadRequestHttpException('Pilih peran dan cakupan.');
        }
        try {
            $territory = TerritoryDirectory::resolve($level, $request->getQueryParams());
        } catch (UserException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
        $access->requireAssignment($roleType, $level, $territory);
        return $this->asJson(JamaahOptions::page(TerritoryDirectory::jamaah($level, $territory)));
    }

    public function actionSave($entity)
    {
        $this->onlyPost();
        return $this->actionForm($entity);
    }

    public function actionDelete($entity, $id)
    {
        $this->onlyPost();
        $class = $this->master($entity)['class'];
        $route = ['admin/index', 'entity' => $entity];
        try {
            $photos = Yii::$app->db->transaction(function () use ($class, $entity, $id) {
                $model = $this->findRecord($class, $id, true);
                if ($model instanceof OperatorRoles) {
                    $this->roleAccess->requireAssignment($model->role_type, $model->scope_level, $model->getAttributes());
                }
                if (($entity === 'jamaah' && (string) $model->id === (string) Yii::$app->user->id)
                    || ($model instanceof OperatorRoles && $model->role_type === 'SUPERADMIN'
                        && (string) $model->id === (string) ScopeAccess::currentRole()->id)) {
                    throw new UserException('Akun atau peran yang sedang digunakan tidak dapat dihapus.');
                }
                if ($this->hasReferences($model)) {
                    throw new UserException('Data masih digunakan oleh catatan lain. Pindahkan relasi yang diperlukan sebelum menghapus.');
                }
                $files = $model instanceof Jamaah ? $model->getRiwayatFoto()->select('nama_berkas')->column() : [];
                if (!$model->delete()) {
                    throw new UserException('Data tidak dapat dihapus.');
                }
                return $files;
            });
        } catch (ForbiddenHttpException | NotFoundHttpException $exception) {
            throw $exception;
        } catch (IntegrityException $exception) {
            return $this->handle(new UserException('Data masih digunakan oleh catatan lain.'), $route);
        } catch (\Throwable $exception) {
            return $this->handle($exception, $route);
        }
        foreach ($photos as $file) {
            FotoJamaahService::discard($file);
        }

        return $this->ok('Data berhasil dihapus.', $route);
    }

    public function actionMutasi($id)
    {
        $this->requireGlobalAdmin();
        $this->onlyPost();
        $status = Yii::$app->request->post('status_baru');
        if (!in_array($status, AdminMaster::JAMAAH_STATUSES, true)) {
            throw new BadRequestHttpException('Status tidak sah.');
        }
        $route = ['admin/form', 'entity' => 'jamaah', 'id' => $id];
        try {
            Yii::$app->db->transaction(function () use ($id, $status) {
                $jamaah = $this->findRecord(Jamaah::class, $id, true);
                $active = $status === 'AKTIF' ? 1 : 0;
                if (!$active && (string) $jamaah->id === (string) Yii::$app->user->id) {
                    throw new UserException('Akun yang sedang digunakan tidak dapat dinonaktifkan.');
                }
                if ($jamaah->status_jamaah === $status && (int) $jamaah->is_active === $active) {
                    return;
                }

                $history = new HistoriMutasiJamaah([
                    'jamaah_id' => $jamaah->id,
                    'status_lama' => $jamaah->status_jamaah,
                    'status_baru' => $status,
                    'tanggal_mutasi' => date('Y-m-d'),
                    'alasan_mutasi' => Yii::$app->request->post('alasan_mutasi'),
                    'dicatat_by_jamaah_id' => Yii::$app->user->id,
                ]);
                $jamaah->status_jamaah = $status;
                $jamaah->is_active = $active;
                if (!$history->save() || !$jamaah->save(true, ['status_jamaah', 'is_active'])) {
                    throw new UserException('Status dan histori mutasi tidak dapat disimpan.');
                }
            });
        } catch (NotFoundHttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return $this->handle($exception, $route);
        }
        return $this->ok('Status dan histori mutasi tersimpan.', $route);
    }

    private function master(string $entity): array
    {
        if ($entity === 'role') {
            $this->roleAccess = OperatorRoleAccess::current();
        } else {
            $this->requireGlobalAdmin();
        }
        if (!isset(AdminMaster::DEFINITIONS[$entity])) {
            throw new NotFoundHttpException('Jenis data master tidak ditemukan.');
        }
        return AdminMaster::DEFINITIONS[$entity];
    }

    private function requireGlobalAdmin(): void
    {
        if (ScopeAccess::requireRole('SUPERADMIN')->scope_level !== 'GLOBAL') {
            throw new ForbiddenHttpException('Hanya SUPERADMIN GLOBAL.');
        }
    }

    private function findRecord(string $class, $id, bool $lock = false): BaseModel
    {
        if ((!is_string($id) && !is_int($id)) || !preg_match('/^[1-9][0-9]{0,18}$/D', (string) $id)) {
            throw new NotFoundHttpException('Data tidak ditemukan.');
        }
        $model = $lock
            ? $class::findBySql('SELECT * FROM {{' . $class::tableName() . '}} WHERE [[id]] = :id FOR UPDATE', [':id' => $id])->one()
            : $class::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Data tidak ditemukan.');
        }
        return $model;
    }

    private function inlineFamily(): ?Keluarga
    {
        $number = Yii::$app->request->post('keluarga_baru_no_kk', '');
        $address = Yii::$app->request->post('keluarga_baru_alamat', '');
        if (!is_string($number) || !is_string($address)) {
            throw new BadRequestHttpException('Format data KK tidak valid.');
        }
        $number = trim($number);
        $address = trim($address);
        return $number === '' && $address === '' ? null : new Keluarga(['no_kk' => $number, 'alamat_domisili' => $address ?: null]);
    }

    private function saveRecord(BaseModel $model, array $fields, ?Keluarga $newFamily): bool
    {
        $input = Yii::$app->request->post();
        foreach (array_keys($fields) as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            if (!is_scalar($input[$field])) {
                throw new BadRequestHttpException('Format isian tidak valid.');
            }
            $value = trim((string) $input[$field]);
            $model->$field = $value === '' ? null : $value;
        }

        if ($model instanceof OperatorRoles) {
            $scopeField = strtolower((string) $model->scope_level) . '_id';
            foreach (['daerah_id', 'desa_id', 'kelompok_id'] as $field) {
                if ($field !== $scopeField) {
                    $model->$field = null;
                }
            }
        }
        $valid = $model->validate();
        if ($model instanceof Kelompok && !$model->hasErrors('desa_id') && array_key_exists('daerah_id', $input)
            && (!is_scalar($input['daerah_id']) || (string) $model->desa?->daerah_id !== (string) $input['daerah_id'])) {
            $model->addError('desa_id', 'Desa induk harus berada di Daerah yang dipilih.');
        }
        if ($model instanceof Jamaah) {
            if ($newFamily) {
                if ($model->keluarga_id !== null) {
                    $model->addError('keluarga_id', 'Pilih KK yang sudah ada atau tambahkan KK baru.');
                }
                if (!$newFamily->validate()) {
                    $model->addError('keluarga_id', implode(' ', $newFamily->getFirstErrors()));
                }
            }
            $submittedTerritory = array_intersect_key($input, ['desa_id' => true, 'daerah_id' => true]);
            if ($submittedTerritory && !$model->hasErrors('kelompok_id')) {
                $kelompok = $model->kelompok;
                $actualTerritory = ['desa_id' => $kelompok?->desa_id, 'daerah_id' => $kelompok?->desa?->daerah_id];
                foreach ($submittedTerritory as $field => $value) {
                    if (!is_scalar($value) || (string) $actualTerritory[$field] !== (string) $value) {
                        $model->addError('kelompok_id', 'Kelompok harus berada di Desa dan Daerah yang dipilih.');
                        break;
                    }
                }
            }
            $password = Yii::$app->request->post('password', '');
            if ($model->isNewRecord || $password !== '') {
                if (!Jamaah::isValidNewPassword($password)) {
                    $model->addError('password', 'Kata sandi harus terdiri dari 12–72 byte.');
                } else {
                    $model->setPassword($password);
                }
            }
            if ($model->isNewRecord) {
                if ($model->username === null) {
                    $model->addError('username', 'Username wajib diisi untuk akun baru.');
                }
                $model->is_active = 1;
                $model->status_jamaah = 'AKTIF';
            }
            if ($model->tanggal_lahir !== null && !(new DateValidator(['format' => 'php:Y-m-d']))->validate($model->tanggal_lahir)) {
                $model->addError('tanggal_lahir', 'Tanggal lahir tidak valid.');
            }
        }

        if ($model instanceof OperatorRoles
            && $model->getOldAttribute('role_type') === 'SUPERADMIN' && (string) $model->id === (string) ScopeAccess::currentRole()->id
            && ((string) $model->jamaah_id !== (string) Yii::$app->user->id
                || $model->role_type !== 'SUPERADMIN' || $model->scope_level !== 'GLOBAL')) {
            $model->addError('role_type', 'Pindah ke peran Superadmin Global lain sebelum mengubah peran yang sedang digunakan.');
        }

        if (!$valid || $model->hasErrors()) {
            return false;
        }
        if ($model instanceof OperatorRoles) {
            $this->roleAccess->requireAssignment($model->role_type, $model->scope_level, $model->getAttributes());
        }

        $filename = null;
        $before = $model->getOldAttributes();
        $selectedFamily = $model instanceof Jamaah ? $model->keluarga_id : null;
        try {
            if ($model instanceof Jamaah && ($upload = UploadedFile::getInstanceByName('foto_profil'))) {
                $filename = FotoJamaahService::stage($upload);
                $model->foto_profil = $filename;
            }
            return Yii::$app->db->transaction(function () use ($model, $newFamily, $filename, $input) {
                if ($model instanceof OperatorRoles) {
                    return $this->saveRole($model, $input);
                }
                if ($model instanceof Jamaah) {
                    KeluargaService::saveMember($model, $newFamily);
                    if ($filename !== null) {
                        FotoJamaahService::record($model, $filename);
                    }
                    return true;
                }
                if ($model instanceof Keluarga) {
                    KeluargaService::saveFamily($model);
                    return true;
                }
                return $model->save(false);
            });
        } catch (IntegrityException $exception) {
            FotoJamaahService::discard($filename);
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $model->addError('id', $code === 1062 && ($model instanceof Keluarga || ($newFamily && $newFamily->isNewRecord))
                ? 'Nomor KK sudah terdaftar. Pilih KK yang sudah ada.'
                : ($code === 1062
                ? 'Kode, username, atau kombinasi data tersebut sudah terdaftar.'
                : 'Data tidak dapat disimpan. Periksa kembali pilihan relasi.'));
        } catch (UserException $exception) {
            FotoJamaahService::discard($filename);
            $model->addError('id', $exception->getMessage());
        } catch (\Throwable $exception) {
            FotoJamaahService::discard($filename);
            throw $exception;
        }
        if ($model instanceof Jamaah) {
            $model->setOldAttributes($before === [] ? null : $before);
            $model->id = $before['id'] ?? null;
            $model->keluarga_id = $selectedFamily;
            $model->foto_profil = $before['foto_profil'] ?? null;
        }
        return false;
    }

    private function saveRole(OperatorRoles $model, array $input): bool
    {
        // Lock accounts before role rows, as OperatorRoles::beforeSave() does for scope consistency.
        $accounts = array_unique(array_filter([$model->jamaah_id, $model->getOldAttribute('jamaah_id')]));
        sort($accounts, SORT_REGULAR);
        foreach ($accounts as $id) {
            Jamaah::findForUpdate($id) ?? throw new UserException('Akun jamaah tidak ditemukan.');
        }

        $current = $model->isNewRecord ? null : $this->findRecord(OperatorRoles::class, $model->id, true);
        if ($current) {
            $this->roleAccess->requireAssignment($current->role_type, $current->scope_level, $current->getAttributes());
        }
        $territory = TerritoryDirectory::resolve($model->scope_level, $input + $model->getAttributes());
        $this->roleAccess->requireAssignment($model->role_type, $model->scope_level, $territory);

        $assignmentChanged = $model->isNewRecord;
        foreach (['jamaah_id', 'role_type', 'scope_level', ...TerritoryDirectory::FIELDS] as $field) {
            $old = (string) $model->getOldAttribute($field);
            if ($current && (string) $current->$field !== $old) {
                throw new UserException('Penugasan baru saja diperbarui. Muat ulang halaman untuk mengeditnya.');
            }
            $assignmentChanged = $assignmentChanged || (string) $model->$field !== $old;
        }
        if ($assignmentChanged && !TerritoryDirectory::jamaah($model->scope_level, $territory)
            ->andWhere(['jamaah.id' => $model->jamaah_id])->exists()) {
            $model->addError('jamaah_id', 'Akun jamaah harus berasal dari wilayah sesuai cakupan peran.');
            return false;
        }
        return $model->save(false);
    }

    private function hasReferences(BaseModel $model): bool
    {
        $table = $model::tableName();
        $references = Yii::$app->db->createCommand(
            'SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_SCHEMA = DATABASE()
             AND REFERENCED_TABLE_NAME = :table AND REFERENCED_COLUMN_NAME = :id',
            [':table' => $table, ':id' => 'id']
        )->queryAll();

        // v14 stores these links without a foreign key.
        if (in_array($table, ['daerah', 'desa', 'kelompok'], true)) {
            $references[] = ['table_name' => 'jadwal_pengajian', 'column_name' => $table . '_id'];
        }
        if ($table === 'jamaah') {
            $references[] = ['table_name' => 'notulensi_musyawarah', 'column_name' => 'disahkan_by_jamaah_id'];
        }

        foreach ($references as $reference) {
            if ($table === 'jamaah' && $reference['table_name'] === RiwayatFotoJamaah::tableName()) {
                continue;
            }
            if ((new Query())->from($reference['table_name'])->where([$reference['column_name'] => $model->id])->exists()) {
                return true;
            }
        }
        return false;
    }
}
