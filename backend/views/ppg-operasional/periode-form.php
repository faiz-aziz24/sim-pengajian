<?php

use yii\helpers\Html;

$this->title = $model->isNewRecord ? 'Tambah Periode PPG' : 'Periode PPG';
$fields = [
    'tahun_ajaran' => ['Tahun ajaran', 'text'], 'semester' => ['Semester', [1 => 'Semester 1', 2 => 'Semester 2']],
    'kurikulum_id' => ['Versi kurikulum', $versions], 'mulai' => ['Tanggal mulai', 'date'], 'selesai' => ['Tanggal selesai', 'date'],
];
?>
<div class="card">
    <?= Html::beginForm(['ppg-operasional/periode-form', 'id' => $model->id], 'post') ?>
    <div class="card-body">
        <?= Html::errorSummary($model, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <?php if (!$editable): ?>
            <p class="alert alert-info">Pengaturan periode dikunci setelah kelas dibuat.</p>
        <?php elseif (!$versions): ?>
            <p class="alert alert-info">Terbitkan versi kurikulum sebelum membuat periode. <?= Html::a('Buka Versi Kurikulum', ['ppg/index', 'bagian' => 'versi']) ?></p>
        <?php endif ?>
        <div class="row g-3">
            <?php foreach ($fields as $field => [$label, $type]):
                $options = ['id' => $field, 'required' => $editable, 'disabled' => !$editable];
                ?>
                <div class="col-md-6">
                    <?= Html::label($label, $field, ['class' => 'form-label' . ($editable ? ' required' : '')]) ?>
                    <?php if (is_array($type)): ?>
                        <?php if (!$editable): ?>
                            <?php $display = $type[$model->$field] ?? $model->$field; ?>
                            <?= Html::textInput(null, $display, ['id' => $field, 'class' => 'form-control', 'readonly' => true]) ?>
                        <?php else: ?>
                            <?= Html::dropDownList($field, $model->$field, $type, $options + ['class' => 'form-select', 'prompt' => 'Pilih ' . strtolower($label)]) ?>
                        <?php endif ?>
                    <?php else: ?>
                        <?= Html::input($type, $field, $model->$field, $options + ['class' => 'form-control',
                            'placeholder' => $field === 'tahun_ajaran' ? '2026/2027' : null, 'maxlength' => $field === 'tahun_ajaran' ? 9 : null]) ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?php if ($editable && $versions): ?><?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?><?php endif ?>
        <?= Html::a('Kembali', ['ppg-operasional/periode'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
