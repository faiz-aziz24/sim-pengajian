<?php

use yii\helpers\Html;

$tabs = [
    'pengajian' => ['Infaq Generus', 'program-infaq/pengajian'],
    'pengeluaran' => ['Pengeluaran Kas', 'keuangan/pengeluaran'],
    'penyaluran' => ['Penyaluran Berjenjang', 'keuangan/penyaluran'],
    'alokasi' => ['Alokasi dari Kas Umum', 'keuangan/alokasi'],
];
?>
<nav class="nav nav-tabs mb-3" aria-label="Kas Muda-Mudi">
    <?php foreach ($tabs as $section => [$label, $route]): ?>
        <?= Html::a($label, [$route, 'kas' => 'MUDA_MUDI'], [
            'class' => 'nav-link' . ($active === $section ? ' active' : ''),
            'aria-current' => $active === $section ? 'page' : null,
        ]) ?>
    <?php endforeach ?>
</nav>
