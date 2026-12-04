<?php

namespace backend\models;

use common\models\{Daerah, Desa, Kelompok};
use common\services\ScopeAccess;

final class TerritoryOptions
{
    public static function forActiveRole(): array
    {
        $territories = [];
        foreach ([
            'daerah_id' => [Daerah::class, 'nama_daerah', null],
            'desa_id' => [Desa::class, 'nama_desa', 'daerah_id'],
            'kelompok_id' => [Kelompok::class, 'nama_kelompok', 'desa_id'],
        ] as $field => [$class, $label, $parent]) {
            $query = $class::find();
            ScopeAccess::filter($query, $class::tableName());
            $territories[$field] = ['options' => [], 'attributes' => []];
            foreach ($query->orderBy([$label => SORT_ASC, 'id' => SORT_ASC])->asArray()->all() as $item) {
                $territories[$field]['options'][$item['id']] = $item[$label];
                if ($parent !== null) {
                    $territories[$field]['attributes'][$item['id']] = ['data-parent-id' => $item[$parent]];
                }
            }
        }
        return $territories;
    }
}
