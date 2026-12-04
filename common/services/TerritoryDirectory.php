<?php

namespace common\services;

use common\models\{Daerah, Desa, Jamaah, Kelompok};
use yii\base\UserException;
use yii\db\ActiveQuery;

final class TerritoryDirectory
{
    public const FIELDS = ['DAERAH' => 'daerah_id', 'DESA' => 'desa_id', 'KELOMPOK' => 'kelompok_id'];

    public static function levelsForScope(string $scope): array
    {
        if ($scope === 'GLOBAL') {
            return self::FIELDS;
        }
        $depth = array_search($scope, array_keys(self::FIELDS), true);
        return $depth === false ? [] : array_slice(self::FIELDS, $depth, null, true);
    }

    public static function resolve(string $level, array $selection): array
    {
        if ($level === 'GLOBAL') {
            return ['daerah_id' => null, 'desa_id' => null, 'kelompok_id' => null];
        }
        $field = self::FIELDS[$level] ?? null;
        $id = $field === null ? null : ($selection[$field] ?? null);
        if (!self::isId($id)) {
            throw new UserException('Lengkapi pilihan wilayah.');
        }

        $owner = match ($level) {
            'DAERAH' => Daerah::findOne((string) $id),
            'DESA' => Desa::findOne((string) $id),
            'KELOMPOK' => Kelompok::findOne((string) $id),
        };
        if (!$owner) {
            throw new UserException('Wilayah yang dipilih tidak ditemukan.');
        }
        $desa = $owner instanceof Kelompok ? $owner->desa : ($owner instanceof Desa ? $owner : null);
        $territory = [
            'daerah_id' => $owner instanceof Daerah ? $owner->id : $desa->daerah_id,
            'desa_id' => $desa?->id,
            'kelompok_id' => $owner instanceof Kelompok ? $owner->id : null,
        ];
        foreach ($territory as $field => $actual) {
            $submitted = $selection[$field] ?? null;
            if ($submitted !== null && $submitted !== ''
                && (!self::isId($submitted) || (string) $submitted !== (string) $actual)) {
                throw new UserException('Pilihan Daerah, Desa, dan Kelompok tidak sesuai.');
            }
        }
        return $territory;
    }

    public static function jamaah(string $level, array $territory): ActiveQuery
    {
        $query = Jamaah::find()
            ->innerJoin(['k' => 'kelompok'], '[[k.id]] = [[jamaah.kelompok_id]]')
            ->innerJoin(['d' => 'desa'], '[[d.id]] = [[k.desa_id]]');
        ScopeAccess::filter($query, 'jamaah');
        return $query->andWhere(match ($level) {
            'GLOBAL' => [],
            'DAERAH' => ['d.daerah_id' => $territory['daerah_id']],
            'DESA' => ['d.id' => $territory['desa_id']],
            'KELOMPOK' => ['k.id' => $territory['kelompok_id']],
        });
    }

    public static function isId($value): bool
    {
        return (is_int($value) || is_string($value)) && preg_match('/^[1-9][0-9]{0,18}$/D', (string) $value);
    }
}
