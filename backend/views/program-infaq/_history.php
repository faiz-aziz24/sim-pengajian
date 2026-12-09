<?php

use common\services\ProgramInfaqService as Infaq;
use yii\helpers\Html;

$rp = static fn ($amount) => 'Rp' . number_format((int)$amount,0,',','.');
?>
<div class="card table-responsive">
    <div class="card-header"><h2 class="card-title">Riwayat Pembayaran</h2></div>
    <table class="table card-table">
        <thead><tr><th>Waktu</th><th>Jenis</th><th>Pokok</th><th>Pembulatan</th><th>Dana bantuan diberikan</th><th>Sukarela</th></tr></thead>
        <tbody>
        <?php foreach ($history as $payment): ?>
            <tr><td><?= Html::encode($payment['dicatat_at']) ?></td><td><?= Html::encode(Infaq::PAYMENT_TYPES[$payment['jenis']]) ?></td>
                <td><?= $rp($payment['pokok']) ?></td><td><?= $rp($payment['pembulatan']) ?></td>
                <td><?= $rp($payment['dana_bantuan']) ?></td><td><?= $rp($payment['sukarela']) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$history): ?><tr><td colspan="6" class="text-secondary">Belum ada pembayaran.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
