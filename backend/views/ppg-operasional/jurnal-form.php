<?php

use common\models\PpgJurnalKbm;
use yii\helpers\Html;

$this->title = ($model->isNewRecord ? 'Catat KBM · ' : 'Edit Jurnal KBM · ') . $label;
$this->registerJs(<<<'JS'
const journal = document.querySelector('[data-ppg-journal]');
const target = journal.elements.target_kelas_id;
const activity = journal.elements.kegiatan;
const start = journal.elements.mulai;
const end = journal.elements.selesai;
const frequency = journal.elements.frekuensi;
const preview = journal.querySelector('[data-ppg-target-preview]');
const showTarget = () => {
    preview.hidden = !target.value;
    preview.querySelector('[data-ppg-capaian]').textContent = target.selectedOptions[0]?.dataset.capaian || '';
    preview.querySelector('[data-ppg-strategi]').textContent = target.selectedOptions[0]?.dataset.strategi || '';
};
target.addEventListener('change', () => {
    if (target.value) activity.value = '';
    showTarget();
});
activity.addEventListener('change', () => {
    if (activity.value) target.value = '';
    showTarget();
});
const syncDates = () => {
    end.readOnly = frequency.value === 'HARIAN';
    if (end.readOnly) end.value = start.value;
};
start.addEventListener('change', syncDates);
frequency.addEventListener('change', syncDates);
syncDates();
showTarget();
JS);
?>
<?= $this->render('_tabs', ['class' => $class, 'tab' => 'jurnal']) ?>
<div class="card">
    <?= Html::beginForm(['ppg-operasional/jurnal-form', 'id' => $class->id, 'catatan' => $model->id], 'post', ['data-ppg-journal' => true]) ?>
    <div class="card-body">
        <?= Html::errorSummary($model, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <div class="row g-3">
            <div class="col-md-6">
                <?= Html::label('Target semester', 'target_kelas_id', ['class' => 'form-label']) ?>
                <?= Html::dropDownList('target_kelas_id', $model->target_kelas_id, $targets, [
                    'id' => 'target_kelas_id', 'class' => 'form-select', 'prompt' => 'Pilih target', 'options' => $targetOptions,
                ]) ?>
            </div>
            <div class="col-md-6">
                <?= Html::label('Kegiatan suplementer', 'kegiatan', ['class' => 'form-label']) ?>
                <?= Html::dropDownList('kegiatan', $model->kegiatan, PpgJurnalKbm::KEGIATAN, [
                    'id' => 'kegiatan', 'class' => 'form-select', 'prompt' => 'Pilih kegiatan',
                ]) ?>
            </div>
            <div class="col-12"><div class="form-hint">Untuk setiap catatan, pilih satu target semester atau satu kegiatan suplementer.</div></div>
            <div class="col-12" data-ppg-target-preview hidden>
                <dl class="bg-light rounded px-3 py-2 mb-0">
                    <dt>Target capaian</dt><dd data-ppg-capaian></dd>
                    <dt>Strategi penyampaian</dt><dd class="mb-0" data-ppg-strategi></dd>
                </dl>
            </div>
            <div class="col-sm-6 col-lg-3">
                <?= Html::label('Frekuensi', 'frekuensi', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('frekuensi', $model->frekuensi, PpgJurnalKbm::FREKUENSI, [
                    'id' => 'frekuensi', 'class' => 'form-select', 'required' => true,
                ]) ?>
            </div>
            <?php foreach (['mulai' => 'Tanggal mulai', 'selesai' => 'Tanggal selesai'] as $field => $label): ?>
                <div class="col-sm-6 col-lg-3">
                    <?= Html::label($label, $field, ['class' => 'form-label required']) ?>
                    <?= Html::input('date', $field, $model->$field, ['id' => $field, 'class' => 'form-control', 'required' => true,
                        'min' => $period->mulai, 'max' => $period->selesai]) ?>
                </div>
            <?php endforeach ?>
            <div class="col-sm-6 col-lg-3">
                <?= Html::label('JPL terlaksana', 'jpl', ['class' => 'form-label']) ?>
                <?= Html::input('number', 'jpl', $model->jpl, ['id' => 'jpl', 'class' => 'form-control', 'min' => '0.01', 'step' => '0.01', 'max' => '9999.99']) ?>
            </div>
            <?php foreach (['materi_disampaikan' => 'Materi yang disampaikan', 'catatan' => 'Catatan'] as $field => $label): ?>
                <div class="col-12">
                    <?= Html::label($label, $field, ['class' => 'form-label']) ?>
                    <?= Html::textarea($field, $model->$field, ['id' => $field, 'class' => 'form-control', 'rows' => 3,
                        'required' => $field === 'materi_disampaikan', 'maxlength' => 12000]) ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Jurnal', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali', ['ppg-operasional/jurnal', 'id' => $class->id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
