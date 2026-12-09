<?php

use common\services\InfaqRoutingService;
use yii\helpers\{Html, Json};

$this->title = 'Penyerahan Kas Umum ke Muda-Mudi';
$levels = [];
foreach ($areas as $level => $area) {
    $levels[$level] = InfaqRoutingService::CASH_LEVELS[$level] . ' · ' . $area->{'nama_' . strtolower($level)};
}
$this->registerJs(<<<'JS'
const level = document.getElementById('alokasi-tingkat');
const position = document.getElementById('alokasi-pos');
const positionsByLevel = JSON.parse(position.dataset.positions);
level.addEventListener('change', () => {
    position.replaceChildren(new Option('Pilih pos', ''));
    for (const [id, label] of Object.entries(positionsByLevel[level.value] || {})) {
        position.add(new Option(label, id));
    }
});
JS);
?>
<div class="card admin-form">
    <?= Html::beginForm(['keuangan/alokasi-form'], 'post') ?>
    <?= Html::hiddenInput('referensi', $data['referensi']) ?>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div>
        <?php endif ?>
        <p>Dana dikurangi dari kas umum saat diserahkan dan masuk ke kas Muda-Mudi di wilayah yang sama setelah dikonfirmasi.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <?= Html::label('Tingkat dan wilayah kas', 'alokasi-tingkat', ['class' => 'form-label required']) ?>
                <?php if (count($levels) === 1): ?>
                    <?= Html::hiddenInput('tingkat', array_key_first($levels)) ?>
                    <?= Html::textInput(null, reset($levels), ['id' => 'alokasi-tingkat', 'class' => 'form-control', 'readonly' => true]) ?>
                <?php else: ?>
                    <?= Html::dropDownList('tingkat', $data['tingkat'], $levels, [
                        'id' => 'alokasi-tingkat', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih kas',
                    ]) ?>
                <?php endif ?>
            </div>
            <div class="col-md-6">
                <?= Html::label('Pos Infaq', 'alokasi-pos', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('pos_infaq_id', $data['pos_infaq_id'], $positions[$data['tingkat']] ?? [], [
                    'id' => 'alokasi-pos', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih pos',
                    'data-positions' => Json::encode($positions),
                ]) ?>
            </div>
            <div class="col-md-6">
                <?= Html::label('Nominal (Rp)', 'alokasi-nominal', ['class' => 'form-label required']) ?>
                <?= Html::input('number', 'nominal', $data['nominal'], [
                    'id' => 'alokasi-nominal', 'class' => 'form-control', 'min' => '0.01', 'step' => '0.01', 'required' => true,
                ]) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Catatan (opsional)', 'alokasi-catatan', ['class' => 'form-label']) ?>
                <?= Html::textInput('catatan', $data['catatan'], ['id' => 'alokasi-catatan', 'class' => 'form-control', 'maxlength' => 255]) ?>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Serahkan Dana', ['class' => 'btn btn-primary', 'disabled' => !$levels]) ?>
        <?= Html::a('Kembali', ['keuangan/alokasi'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
