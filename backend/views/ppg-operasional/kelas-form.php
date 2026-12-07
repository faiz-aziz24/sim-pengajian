<?php

use backend\assets\TerritoryFormAsset;
use yii\helpers\{Html, Url};

$this->title = $source ? 'Edit Pengampu Kelas' : 'Tambah Kelas PPG';
TerritoryFormAsset::register($this);
$this->registerJsFile(Url::base() . '/js/ppg-plotting.js', ['depends' => [TerritoryFormAsset::class]]);
?>
<div class="card">
    <?= Html::beginForm(['ppg-operasional/kelas-form', 'id' => $model->id], 'post', [
        'data-ppg-staff' => Url::to(['ppg-operasional/jamaah-options']),
    ]) ?>
    <div class="card-body">
        <?= Html::errorSummary($model, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <p class="text-secondary"><?= Html::encode($period->label) ?></p>
        <div class="row g-3">
            <div class="col-md-6">
                <?= Html::label('Kelompok', 'kelompok_id', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('kelompok_id', $model->kelompok_id, $groupOptions, [
                    'id' => 'kelompok_id', 'class' => 'form-select', 'prompt' => 'Pilih kelompok', 'required' => true, 'disabled' => $source || !$global,
                ]) ?>
            </div>
            <div class="col-md-6">
                <?= Html::label('Jenjang PPG', 'jenjang_kode', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('jenjang_kode', $model->jenjang_kode, $levels, [
                    'id' => 'jenjang_kode', 'class' => 'form-select', 'prompt' => 'Pilih jenjang', 'required' => true, 'disabled' => (bool) $source,
                ]) ?>
            </div>
            <?php foreach (['wali_id' => 'Wali kelas', 'muballigh_id' => 'Muballigh pengampu'] as $field => $label):
                $id = $model->$field;
                ?>
                <div class="col-md-6">
                    <?= Html::label($label, $field, ['class' => 'form-label']) ?>
                    <?= Html::dropDownList($field, $id, isset($staff[$id]) ? [$id => $staff[$id]] : [], [
                        'id' => $field, 'class' => 'form-select', 'prompt' => '', 'data-ppg-pengampu' => true,
                    ]) ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Kelas', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali', $source ? ['ppg-operasional/kelas', 'id' => $source->id] : ['ppg-operasional/index'],
            ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
