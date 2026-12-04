<?php

namespace backend\models;

use Yii;
use yii\db\Query;

final class ServerDataTable
{
    public static function page(Query $query, array $select): array
    {
        $request = Yii::$app->request;
        $total = (int) $query->count();
        $search = $request->get('search');
        $term = is_string($search['value'] ?? null) ? mb_substr(trim($search['value']), 0, 150) : '';
        if ($term !== '') {
            $matches = ['or'];
            foreach ($select as $column) {
                $matches[] = ['like', $column, $term];
            }
            $query->andWhere($matches);
        }

        $fields = array_keys(array_diff_key($select, ['id' => true]));
        $order = $request->get('order');
        $column = (int) ($order[0]['column'] ?? 0);
        $direction = ($order[0]['dir'] ?? '') === 'desc' ? SORT_DESC : SORT_ASC;
        $filtered = $term === '' ? $total : (int) $query->count();
        $rows = $query->select($select)
            ->orderBy([$fields[$column] ?? $fields[0] => $direction, $select['id'] => SORT_ASC])
            ->offset(max(0, (int) $request->get('start', 0)))
            ->limit(max(1, min(100, (int) $request->get('length', 25))))
            ->all();

        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return [
            'draw' => (int) $request->get('draw', 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $rows,
        ];
    }
}
