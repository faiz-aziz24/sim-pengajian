<?php

use backend\assets\PengeluaranFormAsset;
use common\models\PengeluaranInfaq;
use common\services\InfaqRoutingService;
use yii\helpers\{Html, Json};

$kas = $cash === 'MUDA_MUDI' ? $cash : null;
$title = $expense ? 'Edit Pengeluaran Kas' : 'Tambah Pengeluaran Kas';
if (!$modal) {
    $this->title = $title;
    PengeluaranFormAsset::register($this);
}
$levels = array_intersect_key(InfaqRoutingService::CASH_LEVELS, $areas);
$selectedLevel = count($levels) === 1 ? array_key_first($levels) : $data['tingkat_wilayah'];
$regionNames = [];
foreach ($areas as $level => $area) {
    $regionNames[$level] = $area?->{'nama_' . strtolower($level)} ?? 'Pusat';
}
$categories = [];
foreach (PengeluaranInfaq::CATEGORIES as $category) {
    $categories[$category] = ucwords(strtolower(str_replace('_', ' ', $category)));
}
$availablePositions = $positions[$selectedLevel] ?? [];
?>
<div <?= $modal ? '' : 'class="card admin-form"' ?>>
    <?= Html::beginForm(['keuangan/pengeluaran-form', 'id' => $expense?->id, 'kas' => $kas], 'post', [
        'enctype' => 'multipart/form-data', 'data-expense-form' => true,
        'data-title' => $title, 'data-positions' => Json::encode($positions),
    ]) ?>
    <div class="card-body">
        <div class="alert alert-danger" role="alert" tabindex="-1" data-expense-error <?= $error ? '' : 'hidden' ?>>
            <?= Html::encode($error ?? '') ?>
        </div>
        <div class="row g-3">
            <div class="col-sm-6">
                <?= Html::label('Tingkat kas', 'tingkat_wilayah', ['class' => 'form-label required']) ?>
                <?php if (count($levels) === 1): ?>
                    <?= Html::hiddenInput('tingkat_wilayah', array_key_first($levels)) ?>
                    <?= Html::textInput(null, reset($levels), ['id' => 'tingkat_wilayah', 'class' => 'form-control', 'readonly' => true]) ?>
                <?php else: ?>
                    <?= Html::dropDownList('tingkat_wilayah', $selectedLevel, $levels, [
                        'id' => 'tingkat_wilayah', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih tingkat kas',
                        'options' => array_map(static fn ($name) => ['data-wilayah' => $name], $regionNames),
                    ]) ?>
                <?php endif ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Wilayah kas', 'wilayah-kas', ['class' => 'form-label']) ?>
                <?= Html::textInput(null, $regionNames[$selectedLevel] ?? '', [
                    'id' => 'wilayah-kas', 'class' => 'form-control', 'readonly' => true,
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Pos Infaq', 'pos_infaq_id', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('pos_infaq_id', $data['pos_infaq_id'], $availablePositions, [
                    'id' => 'pos_infaq_id', 'class' => 'form-select', 'required' => true,
                    'prompt' => $availablePositions ? 'Pilih pos' : 'Belum ada pos untuk tingkat kas ini',
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Kategori', 'kategori_pengeluaran', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('kategori_pengeluaran', $data['kategori_pengeluaran'], $categories, [
                    'id' => 'kategori_pengeluaran', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih kategori',
                ]) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Judul pengeluaran', 'judul_pengeluaran', ['class' => 'form-label required']) ?>
                <?= Html::textInput('judul_pengeluaran', $data['judul_pengeluaran'], [
                    'id' => 'judul_pengeluaran', 'class' => 'form-control', 'required' => true, 'maxlength' => 150,
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Nominal (Rp)', 'nominal', ['class' => 'form-label required']) ?>
                <?= Html::input('number', 'nominal', $data['nominal'], [
                    'id' => 'nominal', 'class' => 'form-control', 'required' => true, 'min' => '0.01', 'step' => '0.01',
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Tanggal', 'tanggal_pengeluaran', ['class' => 'form-label required']) ?>
                <?= Html::input('date', 'tanggal_pengeluaran', $data['tanggal_pengeluaran'], [
                    'id' => 'tanggal_pengeluaran', 'class' => 'form-control', 'required' => true,
                ]) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Rincian penggunaan', 'rincian_penggunaan', ['class' => 'form-label']) ?>
                <?= Html::textarea('rincian_penggunaan', $data['rincian_penggunaan'], ['id' => 'rincian_penggunaan', 'class' => 'form-control', 'rows' => 3]) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Bukti nota', 'bukti_nota', ['class' => 'form-label' . ($expense ? '' : ' required')]) ?>
                <?= Html::fileInput('bukti_nota', null, [
                    'id' => 'bukti_nota', 'class' => 'form-control', 'required' => !$expense, 'accept' => 'application/pdf,image/jpeg,image/png',
                ]) ?>
                <div class="form-hint">
                    PDF, JPG, atau PNG, maksimal 5 MB.
                    <?php if ($expense?->bukti_nota_path): ?>
                        <?= Html::a('Lihat nota saat ini', ['keuangan/nota', 'id' => $expense->id, 'kas' => $kas]) ?>. Unggah berkas untuk mengganti nota.
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?php if ($modal): ?>
            <?= Html::button('Batal', ['class' => 'btn btn-outline-secondary', 'data-expense-close' => true]) ?>
        <?php else: ?>
            <?= Html::a('Kembali ke Daftar', ['keuangan/pengeluaran', 'kas' => $kas], ['class' => 'btn btn-outline-secondary']) ?>
        <?php endif ?>
    </div>
    <?= Html::endForm() ?>
</div>
