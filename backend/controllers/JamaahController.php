<?php

namespace backend\controllers;

use backend\models\{AdminMaster, ServerDataTable};
use common\models\{Jamaah, Keluarga, OperatorRoles};
use common\services\{KeluargaService, ScopeAccess, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\IntegrityException;
use yii\helpers\Html;
use yii\validators\DateValidator;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, NotFoundHttpException};

class JamaahController extends BaseController
{
    private const COLUMNS = ['nama' => 'Nama', 'kelompok' => 'Kelompok', 'desa' => 'Desa', 'status' => 'Status jamaah'];
    private const PROFILE_FIELDS = [
        'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'no_telepon', 'keluarga_id', 'hubungan_keluarga', 'status_pernikahan',
    ];

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        ScopeAccess::requireRole('KYAI');
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return true;
    }

    public function actionIndex()
    {
        $role = ScopeAccess::requireRole('KYAI');
        return $this->render('index', ['role' => $role, 'columns' => self::COLUMNS, 'canEdit' => self::canEdit($role)]);
    }

    public function actionData()
    {
        $role = ScopeAccess::requireRole('KYAI');
        $query = TerritoryDirectory::jamaah($role->scope_level, $role->getAttributes(array_values(TerritoryDirectory::FIELDS)))->asArray();
        $page = ServerDataTable::page($query, [
            'id' => 'jamaah.id', 'nama' => 'jamaah.nama_lengkap', 'kelompok' => 'k.nama_kelompok',
            'desa' => 'd.nama_desa', 'status' => 'jamaah.status_jamaah',
        ]);
        foreach ($page['data'] as &$row) {
            $row['actions'] = Html::a('Detail', ['jamaah/view', 'id' => $row['id']], ['class' => 'btn btn-sm btn-outline-primary']);
            if (self::canEdit($role)) {
                $row['actions'] .= ' ' . Html::a('Edit', ['jamaah/form', 'id' => $row['id']], ['class' => 'btn btn-sm btn-outline-secondary']);
            }
        }
        unset($row);
        return $this->asJson($page);
    }

    public function actionView($id)
    {
        $role = ScopeAccess::requireRole('KYAI');
        $person = $this->findPerson($id);
        return $this->render('view', ['person' => $person, 'fields' => $this->labels(), 'canEdit' => self::canEdit($role)]);
    }

    public function actionForm($id = null)
    {
        $role = ScopeAccess::requireRole('KYAI');
        if (!self::canEdit($role)) {
            throw new ForbiddenHttpException('Penambahan dan pembaruan data jamaah dilakukan oleh Kyai Kelompok.');
        }

        $person = $id === null ? new Jamaah(['kelompok_id' => $role->kelompok_id, 'status_pernikahan' => 'BELUM_MENIKAH'])
            : $this->findPerson($id);
        $canCreateLogin = KeluargaService::canCreateGroupLogin($person);
        $families = Keluarga::find();
        ScopeAccess::filter($families, 'keluarga');
        $choices = $families->select('no_kk')->indexBy('id')->orderBy(['no_kk' => SORT_ASC])->column();

        if (Yii::$app->request->isPost) {
            foreach (self::PROFILE_FIELDS as $field) {
                $value = Yii::$app->request->post($field, $person->$field);
                if ($value !== null && !is_scalar($value)) {
                    throw new BadRequestHttpException('Format data jamaah tidak valid.');
                }
                $value = trim((string) $value);
                $person->$field = $value === '' ? null : $value;
            }
            $username = Yii::$app->request->post('username', '');
            $password = Yii::$app->request->post('password', '');
            if (!is_string($username) || !is_string($password)) {
                throw new BadRequestHttpException('Format akun login tidak valid.');
            }
            $username = trim($username);
            $createLogin = $password !== '' || ($username !== '' && $username !== (string) $person->username);
            if ($createLogin) {
                if (!$canCreateLogin) {
                    throw new ForbiddenHttpException('Akun login jamaah ini hanya dapat dikelola oleh Superadmin.');
                }
                $person->username = $username === '' ? null : $username;
            }
            $valid = $person->validate();
            if ($createLogin && ($username === '' || !Jamaah::isValidNewPassword($password))) {
                $person->addError('username', 'Isi username dan kata sandi awal yang terdiri dari 12–72 byte.');
            }
            if ($person->keluarga_id !== null && !isset($choices[$person->keluarga_id])) {
                $person->addError('keluarga_id', 'Pilih keluarga yang tersedia di kelompok Anda.');
            }
            if ($person->tanggal_lahir !== null && !(new DateValidator(['format' => 'php:Y-m-d']))->validate($person->tanggal_lahir)) {
                $person->addError('tanggal_lahir', 'Tanggal lahir tidak valid.');
            }
            if ($valid && !$person->hasErrors()) {
                if ($createLogin) {
                    $person->setPassword($password);
                }
                try {
                    Yii::$app->db->transaction(fn () => KeluargaService::saveMember($person, null, $role->kelompok_id));
                    return $this->ok($id === null ? 'Jamaah ditambahkan.' : 'Data jamaah diperbarui.', ['jamaah/view', 'id' => $person->id]);
                } catch (UserException $error) {
                    $person->addError('id', $error->getMessage());
                } catch (IntegrityException $error) {
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1062 || !$createLogin) {
                        throw $error;
                    }
                    $person->addError('username', 'Username sudah digunakan.');
                }
            }
        }

        return $this->render('form', ['person' => $person, 'fields' => $this->labels(), 'families' => $choices,
            'id' => $id, 'canCreateLogin' => $canCreateLogin]);
    }

    private function findPerson($id): Jamaah
    {
        $person = TerritoryDirectory::isId($id) ? Jamaah::findOne((string) $id) : null;
        return ScopeAccess::requireRecord($person ?? throw new NotFoundHttpException('Jamaah tidak ditemukan.'));
    }

    private function labels(): array
    {
        return array_intersect_key(AdminMaster::DEFINITIONS['jamaah']['fields'], array_flip(self::PROFILE_FIELDS));
    }

    private static function canEdit(OperatorRoles $role): bool
    {
        return $role->role_type === 'KYAI' && $role->scope_level === 'KELOMPOK';
    }
}
