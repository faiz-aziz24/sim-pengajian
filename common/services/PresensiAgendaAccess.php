<?php

namespace common\services;

use common\models\{JadwalPengajian, OperatorRoles};
use yii\web\ForbiddenHttpException;

final class PresensiAgendaAccess
{
    public static function role(): OperatorRoles
    {
        return ScopeAccess::requireRole(OperatorRoles::AGENDA_ROLES);
    }

    public static function types(bool $recording = false): array
    {
        $roles = array_column(ScopeAccess::rolesInScope(), 'role_type');
        if (in_array('SUPERADMIN', $roles, true)) {
            return JadwalPengajian::AGENDA_TYPES;
        }
        return array_intersect_key(JadwalPengajian::AGENDA_TYPES, array_filter([
            'UMUM' => in_array('PENEROBOS', $roles, true),
            'GENERUS' => in_array('KETUA_MUDA_MUDI', $roles, true)
                || (!$recording && in_array('SEKRETARIS_MUDA_MUDI', $roles, true)),
        ]));
    }

    public static function requireType(string $type, bool $recording = false): void
    {
        if (!isset(self::types($recording)[$type])) {
            throw new ForbiddenHttpException('Jenis agenda di luar wewenang peran aktif.');
        }
    }
}
