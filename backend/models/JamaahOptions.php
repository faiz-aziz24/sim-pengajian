<?php

namespace backend\models;

use Yii;
use yii\db\{ActiveQuery, Expression};

final class JamaahOptions
{
    public static function page(ActiveQuery $query, ?Expression $label = null): array
    {
        $request = Yii::$app->request;
        $term = $request->get('term');
        if (is_string($term) && trim($term) !== '') {
            $term = mb_substr(trim($term), 0, 150);
            $query->andWhere(['or', ['like', 'jamaah.nama_lengkap', $term], ['like', 'k.nama_kelompok', $term],
                ['like', 'jamaah.username', $term]]);
        }
        $page = max(1, min(1000000, (int) $request->get('page', 1)));
        $items = $query->select([
            'id' => 'jamaah.id',
            'text' => $label ?? new Expression("CONCAT([[jamaah.nama_lengkap]], ' · ', [[k.nama_kelompok]], ' · ', [[d.nama_desa]])"),
        ])->orderBy(['jamaah.nama_lengkap' => SORT_ASC, 'jamaah.id' => SORT_ASC])
            ->offset(($page - 1) * 25)->limit(26)->asArray()->all();
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return ['results' => array_slice($items, 0, 25), 'pagination' => ['more' => count($items) > 25]];
    }
}
