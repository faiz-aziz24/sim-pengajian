<?php

use yii\helpers\Html;

$rp = static fn ($amount) => 'Rp' . number_format((int)$amount,0,',','.');
$bill = (int)$invoice['pokok'] + (int)$invoice['pembulatan'];
$paid = (int)$invoice['bayar_pokok'] + (int)$invoice['bayar_bulat'];
$status = $bill === 0 ? 'Tanpa tagihan' : ($paid === $bill ? ($invoice['bantuan'] ? 'Lunas dengan Bantuan' : 'Lunas') : 'Belum lunas');
?>
<div class="card mb-3">
    <div class="card-header"><h2 class="card-title"><?= Html::encode($invoice['nama']) ?></h2></div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= Html::encode($status) ?></dd>
            <dt class="col-sm-4">Jatuh tempo</dt><dd class="col-sm-8"><?= Html::encode($invoice['jatuh_tempo'] ?? '—') ?></dd>
            <dt class="col-sm-4">Pokok</dt><dd class="col-sm-8"><?= $rp($invoice['pokok']) ?></dd>
            <dt class="col-sm-4">Pembulatan untuk kas Kelompok</dt><dd class="col-sm-8"><?= $rp($invoice['pembulatan']) ?></dd>
            <dt class="col-sm-4">Pembayaran sendiri</dt><dd class="col-sm-8"><?= $rp($paid - $invoice['bantuan']) ?></dd>
            <dt class="col-sm-4">Bantuan diterima</dt><dd class="col-sm-8"><?= $rp($invoice['bantuan']) ?></dd>
            <dt class="col-sm-4">Sisa tagihan</dt><dd class="col-sm-8"><?= $rp($bill - $paid) ?></dd>
            <dt class="col-sm-4">Infaq sukarela</dt><dd class="col-sm-8"><?= $rp($invoice['sukarela']) ?></dd>
        </dl>
    </div>
</div>
