<?php

use yii\helpers\Html;

$this->title = $program['nama'] . ' · ' . $group['nama_kelompok'];
$rp = static fn ($amount) => 'Rp' . number_format((int)$amount,0,',','.');
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Program',['program-infaq/view','id'=>$program['id']],['class'=>'btn btn-outline-secondary']) ?>
    <?= Html::a('Penyaluran Berjenjang',['keuangan/penyaluran'],['class'=>'btn btn-outline-primary']) ?>
</div>
<div class="card">
    <div class="card-header"><h2 class="card-title">Saldo bantuan <?= $rp($assistance) ?></h2></div>
    <div class="table-responsive"><table class="table card-table">
        <thead><tr><th>Jamaah</th><th>Pokok</th><th>Pembulatan</th><th>Terbayar</th><th>Bantuan</th><th>Sisa</th><th>Sukarela</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $invoice):
            $paid = $invoice['bayar_pokok'] + $invoice['bayar_bulat']; ?>
            <tr><td><?= Html::encode($invoice['nama_lengkap']) ?></td>
                <td><?= $rp($invoice['pokok']) ?></td><td><?= $rp($invoice['pembulatan']) ?></td><td><?= $rp($paid) ?></td>
                <td><?= $rp($invoice['bantuan']) ?></td><td><?= $rp($invoice['pokok'] + $invoice['pembulatan'] - $paid) ?></td>
                <td><?= $rp($invoice['sukarela']) ?></td>
                <td><?= Html::a('Catat Pembayaran',['program-infaq/bayar','id'=>$invoice['id']],['class'=>'btn btn-sm btn-outline-primary']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</div>
