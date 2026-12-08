<?php

namespace common\services;

use common\models\{Daerah, Desa, Kelompok, OperatorRoles};
use yii\db\{ActiveQuery, Query};
use yii\web\ForbiddenHttpException;

final class OperatorRoleAccess
{
    private const KYAI_APPOINTMENTS = ['GLOBAL' => 'DAERAH', 'DAERAH' => 'DESA', 'DESA' => 'KELOMPOK'];

    public readonly array $territory;
    public readonly array $scopesByRole;

    private function __construct(private readonly OperatorRoles $actor)
    {
        $field = TerritoryDirectory::FIELDS[$actor->scope_level] ?? null;
        $this->territory = TerritoryDirectory::resolve($actor->scope_level, $field === null ? [] : [$field => $actor->$field]);
        $levels = array_keys(TerritoryDirectory::levelsForScope($actor->scope_level));
        $scopesByRole = [];
        foreach (OperatorRoles::ROLE_TYPES as $roleType) {
            $allowed = match ($roleType) {
                'SUPERADMIN' => $actor->scope_level === 'GLOBAL' ? [...$levels, 'GLOBAL'] : [],
                'KYAI' => isset(self::KYAI_APPOINTMENTS[$actor->scope_level]) ? [self::KYAI_APPOINTMENTS[$actor->scope_level]] : [],
                default => $levels,
            };
            if ($allowed) {
                $scopesByRole[$roleType] = $allowed;
            }
        }
        $this->scopesByRole = $scopesByRole;
    }

    public static function current(): self
    {
        foreach (ScopeAccess::rolesInScope() as $role) {
            if ($role->role_type === 'KYAI' || ($role->role_type === 'SUPERADMIN' && $role->scope_level === 'GLOBAL')) {
                return new self($role);
            }
        }
        throw new ForbiddenHttpException('Peran Operator dikelola oleh Kyai dan Superadmin Global.');
    }

    public function canManage(string $roleType, string $level): bool
    {
        return in_array($level, $this->scopesByRole[$roleType] ?? [], true);
    }

    public function requireAssignment(string $roleType, string $level, array $territory): void
    {
        if (!$this->canManage($roleType, $level)) {
            throw new ForbiddenHttpException('Peran atau tingkat penugasan ini di luar wewenang Anda.');
        }
        if ($this->actor->scope_level !== 'GLOBAL' && !$this->territories($level)
            ->andWhere(['id' => $territory[TerritoryDirectory::FIELDS[$level]]])->exists()) {
            throw new ForbiddenHttpException('Wilayah penugasan ini di luar wewenang Anda.');
        }
    }

    public function filterList(Query $query): void
    {
        if ($this->actor->scope_level === 'GLOBAL') {
            return;
        }
        $conditions = ['or'];
        foreach (TerritoryDirectory::levelsForScope($this->actor->scope_level) as $level => $field) {
            $conditions[] = ['m.scope_level' => $level, 'm.' . $field => $this->territories($level)->select('id')];
        }
        $query->andWhere(['<>', 'm.role_type', 'SUPERADMIN'])->andWhere($conditions);
    }

    public function territories(string $level): ActiveQuery
    {
        $query = match ($level) {
            'DAERAH' => Daerah::find(),
            'DESA' => Desa::find(),
            'KELOMPOK' => Kelompok::find(),
        };
        if ($this->actor->scope_level === 'GLOBAL') {
            return $query;
        }
        $id = $this->territory[TerritoryDirectory::FIELDS[$level]];
        if ($id !== null) {
            return $query->andWhere(['id' => $id]);
        }
        return $query->andWhere($level === 'DESA' ? ['daerah_id' => $this->territory['daerah_id']]
            : ['desa_id' => $this->territories('DESA')->select('id')]);
    }
}
