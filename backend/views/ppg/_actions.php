<?php

use yii\helpers\Html;

$target = $bagian === 'target';
$keys = $target ? ['id' => $id] : ['bagian' => $bagian, 'id' => $id];
$form = [$target ? 'ppg/target-form' : 'ppg/master-form'] + $keys + $selected;
$delete = [$target ? 'ppg/target-delete' : 'ppg/master-delete'] + $keys;
?>
<div class="d-flex flex-wrap gap-2">
    <?= Html::a($editable ? 'Edit' : 'Lihat', $form, ['class' => 'btn btn-sm btn-outline-primary']) ?>
    <?php if ($adapt): ?>
        <?= Html::a('Sesuaikan', $form + ['sesuaikan' => '1'], ['class' => 'btn btn-sm btn-primary']) ?>
    <?php endif ?>
    <?php if ($editable && $bagian !== 'versi'): ?>
        <?= Html::a('Hapus', $delete, [
            'class' => 'btn btn-sm btn-outline-danger',
            'data' => ['method' => 'post', 'confirm' => $target
                ? 'Hapus target ini? Jika ada target induk, target induk akan dipakai kembali.'
                : 'Hapus data ini?'],
        ]) ?>
    <?php endif ?>
</div>
