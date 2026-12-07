<?php

namespace common\services;

use common\models\{OperatorRoles, PpgKelas};
use Yii;
use yii\db\Query;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

final class PpgAksesKelas
{
    public static function role(): ?OperatorRoles
    {
        $roles = ScopeAccess::assignedRoles(true);
        foreach ($roles ? ScopeAccess::rolesInScope($roles) : [] as $role) {
            if (in_array($role->role_type, ['KURIKULUM', 'SUPERADMIN'], true)) {
                return $role;
            }
        }
        return null;
    }

    public static function assigned(): array
    {
        $account = Yii::$app->user->identity;
        return ['and', ['c.kelompok_id' => $account->kelompok_id],
            ['or', ['c.wali_id' => $account->id], ['c.muballigh_id' => $account->id]]];
    }

    public static function hasAssignment(): bool
    {
        return !Yii::$app->user->isGuest && (new Query())->from(['c' => PpgKelas::tableName()])->where(self::assigned())->exists();
    }

    public static function visible(?OperatorRoles $role): Query
    {
        $query = (new Query())->from(['c' => PpgKelas::tableName()]);
        $scope = self::assigned();
        if ($role !== null) {
            $groups = ScopeAccess::groupIds($role);
            if ($groups === null) {
                return $query;
            }
            $scope = ['or', $scope, ['c.kelompok_id' => $groups]];
        }
        return $query->where($scope);
    }

    public static function find($id, ?OperatorRoles $role): PpgKelas
    {
        if (!TerritoryDirectory::isId($id) || !self::visible($role)->andWhere(['c.id' => $id])->exists()) {
            throw new NotFoundHttpException('Kelas PPG tidak ditemukan.');
        }
        return PpgKelas::findOne($id) ?? throw new NotFoundHttpException('Kelas PPG tidak ditemukan.');
    }

    public static function manages($groupId, ?OperatorRoles $role): bool
    {
        return $role?->scope_level === 'GLOBAL'
            || ($role?->scope_level === 'KELOMPOK' && (string) $role->kelompok_id === (string) $groupId);
    }

    public static function teaches(PpgKelas $class, ?OperatorRoles $role): bool
    {
        $account = Yii::$app->user->identity;
        return self::manages($class->kelompok_id, $role)
            || ((string) $account->kelompok_id === (string) $class->kelompok_id
                && in_array((string) $account->id, [(string) $class->wali_id, (string) $class->muballigh_id], true));
    }

    public static function requireGlobal(?OperatorRoles $role): void
    {
        if ($role?->scope_level !== 'GLOBAL') {
            throw new ForbiddenHttpException('Periode PPG dikelola oleh Superadmin Global.');
        }
    }
}
