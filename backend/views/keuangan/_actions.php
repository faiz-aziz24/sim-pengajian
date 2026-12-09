<?php

use common\services\InfaqRoutingService;
use yii\helpers\Html;

$id = $row['id'];
$kas = $cash === 'MUDA_MUDI' ? $cash : null;
?>
<div class="d-flex flex-wrap gap-2">
    <?php if ($section === 'pengeluaran'): ?>
        <?php if ($row['nota'] === 'Tersedia'): ?>
            <?= Html::a('Lihat Nota', ['keuangan/nota', 'id' => $id, 'kas' => $kas], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
        <?php endif ?>
        <?= Html::a('Edit', ['keuangan/pengeluaran-form', 'id' => $id, 'kas' => $kas], [
            'class' => 'btn btn-sm btn-outline-primary', 'data-expense-open' => true,
        ]) ?>
        <?= Html::a('Hapus', ['keuangan/pengeluaran-delete', 'id' => $id, 'kas' => $kas], [
            'class' => 'btn btn-sm btn-outline-danger',
            'data' => ['method' => 'post', 'confirm' => 'Hapus pengeluaran ini dan kembalikan nominalnya ke saldo kas?'],
        ]) ?>
    <?php elseif ($section === 'sodaqoh' && InfaqRoutingService::canRecord($role)): ?>
        <?php $locked = $row['status'] === 'Sudah diserahkan'; ?>
        <?= Html::a($locked ? 'Edit Catatan' : 'Edit', ['keuangan/sodaqoh-form', 'id' => $id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
        <?php if (!$locked): ?>
            <?= Html::a('Hapus', ['keuangan/sodaqoh-delete', 'id' => $id], [
                'class' => 'btn btn-sm btn-outline-danger',
                'data' => ['method' => 'post', 'confirm' => 'Hapus penerimaan ini dan batalkan penyaluran yang masih menunggu?'],
            ]) ?>
        <?php endif ?>
    <?php elseif ($section === 'alokasi' && $kas && $row['diterima'] === null): ?>
        <?= Html::beginForm(['keuangan/alokasi-terima', 'id' => $id, 'kas' => $kas], 'post') ?>
        <?= Html::submitButton('Konfirmasi Terima', ['class' => 'btn btn-sm btn-outline-primary']) ?>
        <?= Html::endForm() ?>
    <?php elseif ($section === 'penyaluran' && in_array($row['status'], ['PENDING', 'DISERAHKAN'], true)):
        $receiving = $row['status'] === 'DISERAHKAN';
        $level = $receiving ? $row['tujuan'] : $row['asal'];
        $level = $level === 'PUSAT' ? 'DAERAH' : $level;
        ?>
        <?php if ($role->scope_level === 'GLOBAL' || $role->scope_level === $level): ?>
            <?= Html::beginForm(['keuangan/handover', 'id' => $id, 'kas' => $kas], 'post') ?>
            <?= Html::hiddenInput('action_type', $receiving ? 'receive' : 'handover') ?>
            <?= Html::submitButton($receiving ? 'Konfirmasi Terima' : 'Serahkan', ['class' => 'btn btn-sm btn-outline-primary']) ?>
            <?= Html::endForm() ?>
        <?php endif ?>
    <?php endif ?>
</div>
