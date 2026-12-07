<?php

use common\services\PpgTargetService;
use yii\helpers\Html;

$prefix = 'rincian[' . $index . ']';
$kind = $row['jenis'] ?? 'JUZ';
?>
<div class="row g-2 align-items-end border-bottom pb-3 mb-3" data-ppg-detail>
    <div class="col-sm-3">
        <?= Html::label('Jenis', 'rincian-jenis-' . $index, ['class' => 'form-label']) ?>
        <?= Html::dropDownList($prefix . '[jenis]', $kind, PpgTargetService::RINCIAN, [
            'id' => 'rincian-jenis-' . $index, 'class' => 'form-select', 'disabled' => !$editable, 'data-ppg-kind' => true,
        ]) ?>
    </div>
    <?php foreach (['nomor_mulai' => 'Dari', 'nomor_sampai' => 'Sampai'] as $field => $label): ?>
        <div class="col-6 col-sm-2" data-ppg-boundary <?= $kind === 'RINCIAN' ? 'hidden' : '' ?>>
            <?= Html::label($label, $field . '-' . $index, ['class' => 'form-label']) ?>
            <?= Html::input('number', $prefix . '[' . $field . ']', $row[$field] ?? '', [
                'id' => $field . '-' . $index, 'class' => 'form-control', 'min' => '1',
                'max' => $kind === 'JUZ' ? '30' : '114', 'disabled' => !$editable || $kind === 'RINCIAN',
            ]) ?>
        </div>
    <?php endforeach ?>
    <div class="col-sm">
        <?= Html::label('Keterangan', 'rincian-keterangan-' . $index, ['class' => 'form-label']) ?>
        <?= Html::textInput($prefix . '[keterangan]', $row['keterangan'] ?? '', [
            'id' => 'rincian-keterangan-' . $index, 'class' => 'form-control', 'maxlength' => 250, 'readonly' => !$editable,
        ]) ?>
    </div>
    <?php if ($editable): ?>
        <div class="col-sm-auto">
            <?= Html::button('Hapus', ['class' => 'btn btn-outline-danger', 'data-ppg-remove' => true, 'aria-label' => 'Hapus rincian']) ?>
        </div>
    <?php endif ?>
</div>
