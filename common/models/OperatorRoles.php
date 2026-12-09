<?php
namespace common\models;

use Yii;

/** Model for `operator_roles`. Generated from the v14 schema, not editable by Gii. */
class OperatorRoles extends BaseModel
{
    public const MUBALIGH_TYPES = ['MUBALIGH_SETEMPAT', 'MUBALIGH_TUGASAN'];
    public const ATTENDANCE_ROLES = ['PENEROBOS', 'KETUA_MUDA_MUDI'];
    public const AGENDA_ROLES = [...self::ATTENDANCE_ROLES, 'SEKRETARIS_MUDA_MUDI'];
    public const ROLE_TYPES = ['SEKRETARIS', 'PPG', ...self::AGENDA_ROLES, 'BENDAHARA', 'BENDAHARA_MUDA_MUDI', 'PNKB', 'KEMATIAN_SOSIAL',
        'KYAI', ...self::MUBALIGH_TYPES, 'SUPERADMIN'];

    public static function typeLabel(string $type): string
    {
        return in_array($type, ['PNKB', 'PPG'], true) ? $type : str_replace('Muda Mudi', 'Muda-Mudi', ucwords(strtolower(str_replace('_', ' ', $type))));
    }

    public static function tableName() { return 'operator_roles'; }
    public function rules() { return [
            [['jamaah_id', 'role_type', 'scope_level'], 'required'],
            [['jamaah_id', 'daerah_id', 'desa_id', 'kelompok_id'], 'integer'],
            [['scope_key'], 'string', 'max' => 100],
            [['role_type'], 'in', 'range' => self::ROLE_TYPES],
            [['scope_level'], 'in', 'range' => ['GLOBAL','DAERAH','DESA','KELOMPOK']],
            [['created_at'], 'safe']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'jamaah_id' => 'Jamaah Id', 'role_type' => 'Role Type', 'scope_level' => 'Scope Level', 'daerah_id' => 'Daerah Id', 'desa_id' => 'Desa Id', 'kelompok_id' => 'Kelompok Id', 'created_at' => 'Created At', 'scope_key' => 'Scope Key']; }
    public function getJamaah() { return $this->hasOne(Jamaah::class, ['id' => 'jamaah_id']); }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }
    public function getDesa() { return $this->hasOne(Desa::class, ['id' => 'desa_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }

    public function scopeKey(): ?string
    {
        if ($this->scope_level === 'GLOBAL') {
            return $this->role_type === 'SUPERADMIN' ? 'GLOBAL:*' : null;
        }
        $id = match ($this->scope_level) {
            'DAERAH' => $this->daerah_id,
            'DESA' => $this->desa_id,
            'KELOMPOK' => $this->kelompok_id,
            default => null,
        };
        return $id ? $this->scope_level . ':' . (int) $id : null;
    }

    public function scopeLabel(): string
    {
        return match ($this->scope_level) {
            'DAERAH' => 'Daerah ' . ($this->daerah?->nama_daerah ?? '#' . $this->daerah_id),
            'DESA' => 'Desa ' . ($this->desa?->nama_desa ?? '#' . $this->desa_id),
            'KELOMPOK' => 'Kelompok ' . ($this->kelompok?->nama_kelompok ?? '#' . $this->kelompok_id),
            default => 'Global',
        };
    }

    public function transactions()
    {
        return [self::SCENARIO_DEFAULT => self::OP_INSERT | self::OP_UPDATE];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $scope = $this->scopeKey();
        if ($scope === null) {
            $this->addError('scope_level', 'Pilih cakupan peran yang valid.');
            return false;
        }
        $unchanged = !$insert;
        foreach (['jamaah_id', 'role_type', 'scope_level', 'daerah_id', 'desa_id', 'kelompok_id'] as $field) {
            $unchanged = $unchanged && (string) $this->$field === (string) $this->getOldAttribute($field);
        }
        if (!$unchanged) {
            // Serialize assignments for the same account, including concurrent requests from multiple admins.
            $account = Yii::$app->db->createCommand('SELECT id FROM {{jamaah}} WHERE id = :id FOR UPDATE', [
                ':id' => $this->jamaah_id,
            ])->queryScalar();
            if ($account === false) {
                $this->addError('jamaah_id', 'Akun jamaah tidak ditemukan.');
                return false;
            }
            $otherRoles = self::findBySql('SELECT * FROM {{operator_roles}} WHERE jamaah_id = :id FOR UPDATE', [
                ':id' => $this->jamaah_id,
            ])->all();
            foreach ($otherRoles as $other) {
                if ((string) $other->id !== (string) $this->id && $other->scopeKey() !== $scope) {
                    $this->addError('scope_level', 'Akun ini sudah memiliki peran di ' . $other->scopeLabel()
                        . '. Semua peran akun harus memakai cakupan yang sama.');
                    return false;
                }
            }
        }
        $this->scope_key = $scope;
        return true;
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) return false;
        $lvl = $this->scope_level;
        if ($lvl === 'GLOBAL' && $this->role_type !== 'SUPERADMIN') { $this->addError('scope_level','GLOBAL hanya untuk SUPERADMIN.'); return false; }
        if ($lvl === 'GLOBAL') { $this->scope_key='GLOBAL:*'; $this->daerah_id=null; $this->desa_id=null; $this->kelompok_id=null; }
        elseif ($lvl === 'DAERAH' && $this->daerah_id) { $this->scope_key='DAERAH:'.$this->daerah_id; $this->desa_id=null; $this->kelompok_id=null; }
        elseif ($lvl === 'DESA' && $this->desa_id) { $this->scope_key='DESA:'.$this->desa_id; $this->kelompok_id=null; }
        elseif ($lvl === 'KELOMPOK' && $this->kelompok_id) { $this->scope_key='KELOMPOK:'.$this->kelompok_id; }
        else { $this->addError('scope_level', 'Wilayah scope wajib dipilih.'); return false; }
        return true;
    }

}
