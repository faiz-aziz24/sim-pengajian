<?php

use yii\helpers\Html;

$this->title = ($ownCard ?? false) ? 'QR Saya' : 'Kartu Jamaah · ' . $j->nama_lengkap;
?>
<div class="card mx-auto" style="max-width:420px">
    <div class="card-body text-center">
        <h2 class="h3"><?= Html::encode($j->nama_lengkap) ?></h2>
        <p class="text-secondary"><?= Html::encode($j->kelompok?->nama_kelompok ?? '—') ?></p>
        <?= Html::img($qr, ['class' => 'img-fluid', 'width' => 280, 'height' => 280, 'alt' => 'QR presensi ' . $j->nama_lengkap]) ?>
        <p class="text-secondary mt-2">Tunjukkan QR ini kepada petugas presensi.</p>
        <button onclick="window.print()" class="btn btn-outline-primary d-print-none">Cetak Kartu</button>
    </div>
</div>
