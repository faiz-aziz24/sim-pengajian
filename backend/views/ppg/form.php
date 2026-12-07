<?php

use backend\assets\TablerAsset;
use common\services\PpgQuran;
use yii\helpers\{Html, Url};

$this->title = $title;
$target = $bagian === 'target';
$route = $target
    ? ['ppg/target-form', 'id' => $source?->id]
    : ['ppg/master-form', 'bagian' => $bagian, 'id' => $source?->getPrimaryKey()];
$route += $selected;
$return = ['ppg/index', 'bagian' => $bagian] + $selected;

if ($target && $editable) {
    $this->registerJsFile(Url::base() . '/js/ppg-target-form.js', ['depends' => [TablerAsset::class]]);
}

$textareas = ['target_capaian', 'strategi_penyampaian', 'indikator', 'catatan_rubrik'];
?>
<div class="card mb-3">
    <?php if ($editable): ?><?= Html::beginForm($route, 'post') ?><?php endif ?>
    <div class="card-body">
        <?= Html::errorSummary($model, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <div class="row g-3">
            <?php foreach ($fields as $field => $label):
                $textarea = in_array($field, $textareas, true);
                $readOnly = !$editable || in_array($field, $locked, true);
                $required = !$readOnly && $model->isAttributeRequired($field);
                $id = 'ppg-' . $field;
                $choices = $lists[$field] ?? null;
                $value = $model->$field;
                ?>
                <div class="<?= $textarea ? 'col-12' : 'col-md-6' ?>">
                    <?= Html::label($label, $id, ['class' => 'form-label' . ($required ? ' required' : '')]) ?>
                    <?php if ($choices !== null && $readOnly): ?>
                        <?= Html::textInput(null, $choices[$value] ?? $value, ['id' => $id, 'class' => 'form-control', 'readonly' => true]) ?>
                    <?php elseif ($choices !== null): ?>
                        <?= Html::dropDownList($field, $value, $choices, [
                            'id' => $id, 'class' => 'form-select', 'required' => $required,
                            'prompt' => $required ? 'Pilih ' . strtolower($label) : '—',
                        ]) ?>
                    <?php elseif ($textarea): ?>
                        <?= Html::textarea($field, $value, [
                            'id' => $id, 'class' => 'form-control', 'rows' => 3, 'maxlength' => 12000,
                            'required' => $required, 'readonly' => $readOnly,
                        ]) ?>
                    <?php else:
                        $input = ['id' => $id, 'class' => 'form-control', 'required' => $required, 'readonly' => $readOnly];
                        $type = match ($field) {
                            'bobot_jpl' => 'number', 'urutan' => 'number', default => 'text',
                        };
                        if ($type === 'number') {
                            $input += ['min' => $field === 'bobot_jpl' ? '0.01' : '1', 'step' => $field === 'bobot_jpl' ? '0.01' : '1'];
                        }
                        ?>
                        <?= Html::input($type, $field, $value, $input) ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
        <?php if ($target && ($editable || $details)): ?>
            <section class="border-top pt-3 mt-4" data-ppg-details
                <?php if ($editable): ?>data-ppg-quran="<?= Html::encode(json_encode(PpgQuran::formData(), JSON_THROW_ON_ERROR)) ?>"<?php endif ?>>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h3 mb-0">Rincian Target</h2>
                    <?php if ($editable): ?>
                        <?= Html::button('Tambah Rincian', ['class' => 'btn btn-outline-primary', 'data-ppg-add' => true]) ?>
                    <?php endif ?>
                </div>
                <div data-ppg-rows>
                    <?php foreach ($details as $index => $row): ?>
                        <?= $this->render('_rincian', compact('index', 'row', 'editable')) ?>
                    <?php endforeach ?>
                </div>
                <?php if ($editable): ?>
                    <template data-ppg-template><?= $this->render('_rincian', ['index' => '__INDEX__', 'row' => [], 'editable' => true]) ?></template>
                <?php endif ?>
            </section>
        <?php endif ?>
    </div>
    <div class="card-footer d-flex gap-2">
        <?php if ($editable): ?><?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?><?php endif ?>
        <?= Html::a('Kembali ke Daftar', $return, ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?php if ($editable): ?><?= Html::endForm() ?><?php endif ?>
</div>
