<?php

use yii\helpers\Html;

$tabs = [
    'kelas' => ['Plotting Generus', ['ppg-operasional/kelas', 'id' => $class->id]],
    'jurnal' => ['Jurnal KBM', ['ppg-operasional/jurnal', 'id' => $class->id]],
    'progres' => ['Progres Individu', ['ppg-operasional/matriks', 'id' => $class->id, 'mode' => 'progres']],
    'nilai' => ['Lembar Prestasi', ['ppg-operasional/matriks', 'id' => $class->id, 'mode' => 'nilai']],
];
?>
<p class="mb-3"><?= Html::a('‹ Daftar Kelas', ['ppg-operasional/index', 'periode' => $class->periode_id]) ?></p>
<nav class="nav nav-tabs mb-3" aria-label="Bagian kelas PPG">
    <?php foreach ($tabs as $key => [$name, $route]): ?>
        <?= Html::a($name, $route, ['class' => 'nav-link' . ($tab === $key ? ' active' : ''),
            'aria-current' => $tab === $key ? 'page' : null]) ?>
    <?php endforeach ?>
</nav>
