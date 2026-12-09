<?php
namespace common\models;

/** Model for `jamaah`. Generated from the v14 schema, not editable by Gii. */
class Jamaah extends BaseModel implements \yii\web\IdentityInterface
{
    public static function tableName() { return 'jamaah'; }
    public function rules() { return [
            [['kelompok_id', 'nama_lengkap', 'jenis_kelamin', 'hubungan_keluarga'], 'required'],
            [['keluarga_id', 'kelompok_id', 'is_berpenghasilan', 'is_active', 'is_ready_taaruf'], 'integer'],
            [['kelompok_id'], 'exist', 'targetClass' => Kelompok::class, 'targetAttribute' => 'id', 'message' => 'Kelompok tidak ditemukan.'],
            [['keluarga_id'], 'exist', 'targetClass' => Keluarga::class, 'targetAttribute' => 'id', 'message' => 'Nomor KK tidak ditemukan.'],
            [['nik'], 'string', 'max' => 16],
            [['nama_lengkap'], 'string', 'max' => 100],
            [['no_telepon'], 'string', 'max' => 20],
            [['foto_profil', 'password_hash', 'auth_key'], 'string', 'max' => 255],
            [['username'], 'string', 'max' => 50],
            [['username'], 'unique', 'message' => 'Username sudah digunakan.'],
            [['jenis_kelamin'], 'in', 'range' => ['L','P']],
            [['hubungan_keluarga'], 'in', 'range' => ['KEPALA_KELUARGA','ISTRI','ANAK','FAMILI_LAIN']],
            [['status_pernikahan'], 'in', 'range' => ['BELUM_MENIKAH','MENIKAH','JANDA_DUDA']],
            [['status_jamaah'], 'in', 'range' => ['AKTIF','MERANTAU','KELUAR_DAERAH','MENINGGAL','PINDAH_FAHAM','PENCERAMAH_LUAR']],
            [['tanggal_lahir', 'created_at', 'taaruf_consent_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'keluarga_id' => 'Keluarga Id', 'kelompok_id' => 'Kelompok Id', 'nik' => 'Nik', 'nama_lengkap' => 'Nama Lengkap', 'jenis_kelamin' => 'Jenis Kelamin', 'tanggal_lahir' => 'Tanggal Lahir', 'no_telepon' => 'No Telepon', 'foto_profil' => 'Foto Profil', 'hubungan_keluarga' => 'Hubungan Keluarga', 'status_pernikahan' => 'Status Pernikahan', 'is_berpenghasilan' => 'Is Berpenghasilan', 'status_jamaah' => 'Status Jamaah', 'is_active' => 'Is Active', 'is_ready_taaruf' => 'Is Ready Taaruf', 'username' => 'Username', 'password_hash' => 'Password Hash', 'created_at' => 'Created At', 'auth_key' => 'Auth Key']; }
    public function getKeluarga() { return $this->hasOne(Keluarga::class, ['id' => 'keluarga_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }

    public function getRiwayatFoto()
    {
        return $this->hasMany(RiwayatFotoJamaah::class, ['jamaah_id' => 'id'])->orderBy(['id' => SORT_DESC]);
    }

    public static function findForUpdate($id): ?self
    {
        return self::findBySql('SELECT * FROM {{jamaah}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
    }


    public static function findIdentity($id) { return static::findOne(['id' => $id, 'is_active' => 1]); }
    public static function findIdentityByAccessToken($token, $type = null) { return null; }
    public function getId() { return $this->id; }
    public function getAuthKey() { return $this->auth_key; }
    public function validateAuthKey($authKey) { return $this->auth_key && hash_equals((string)$this->auth_key, (string)$authKey); }
    public static function findByUsername($username) { return static::findOne(['username' => $username, 'is_active' => 1]); }
    public function validatePassword($password) { return $this->password_hash && \Yii::$app->security->validatePassword($password, $this->password_hash); }
    public static function isValidNewPassword($password): bool
    {
        return is_string($password) && strlen($password) >= 12 && strlen($password) <= 72 && !str_contains($password, "\0");
    }
    public function setPassword($password) { $this->password_hash = \Yii::$app->security->generatePasswordHash($password); $this->auth_key = \Yii::$app->security->generateRandomString(); }
    public function getRoles() { return $this->hasMany(OperatorRoles::class, ['jamaah_id' => 'id']); }

}
