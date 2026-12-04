<?php

use backend\assets\TerritoryFormAsset;
use yii\helpers\{Html, Url};

$this->title = $receipt ? 'Edit Sodaqoh' : 'Tambah Sodaqoh';
$route = ['keuangan/sodaqoh-form', 'id' => $receipt?->id];
$selected = $jamaah ? [$jamaah->id => $jamaah->nama_lengkap . ' · ' . $jamaah->kelompok->nama_kelompok] : [];
if (!$locked) {
    TerritoryFormAsset::register($this);
    $this->registerJs(<<<'JS'
jQuery('#jamaah_id').select2({
    width: '100%',
    placeholder: 'Cari jamaah',
    ajax: { url: document.getElementById('jamaah_id').dataset.source, dataType: 'json', delay: 250 },
    language: { noResults: () => 'Jamaah tidak ditemukan', searching: () => 'Mencari…' }
});
JS);
}
?>
<div class="card admin-form">
    <?= Html::beginForm($route, 'post') ?>
    <?php if (!$receipt): ?>
        <?= Html::hiddenInput('client_reference', $data['client_reference']) ?>
    <?php endif ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <?php if ($locked): ?>
            <div class="alert alert-info" role="status">Dana sudah diserahkan. Periode dan keterangan masih bisa diperbarui.</div>
            <?= Html::hiddenInput('jamaah_id', $data['jamaah_id']) ?>
            <?= Html::hiddenInput('pos_infaq_id', $data['pos_infaq_id']) ?>
        <?php endif ?>
        <div class="row g-3">
            <div class="col-sm-6">
                <?= Html::label('Jamaah', 'jamaah_id', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('jamaah_id', $data['jamaah_id'], $selected, [
                    'id' => 'jamaah_id', 'class' => 'form-select', 'prompt' => 'Pilih jamaah', 'required' => true,
                    'disabled' => $locked, 'data-source' => Url::to(['keuangan/jamaah']),
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Pos Infaq', 'pos_infaq_id', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('pos_infaq_id', $data['pos_infaq_id'], $positions, [
                    'id' => 'pos_infaq_id', 'class' => 'form-select', 'prompt' => 'Pilih pos', 'required' => true, 'disabled' => $locked,
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Nominal (Rp)', 'nominal', ['class' => 'form-label required']) ?>
                <?= Html::input('number', 'nominal', $data['nominal'], [
                    'id' => 'nominal', 'class' => 'form-control', 'min' => '0.01', 'step' => '0.01', 'required' => true, 'readonly' => $locked,
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Periode', 'periode_bulan', ['class' => 'form-label']) ?>
                <?= Html::input('month', 'periode_bulan', $data['periode_bulan'], ['id' => 'periode_bulan', 'class' => 'form-control']) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Keterangan', 'keterangan', ['class' => 'form-label']) ?>
                <?= Html::textarea('keterangan', $data['keterangan'], ['id' => 'keterangan', 'class' => 'form-control', 'rows' => 3, 'maxlength' => 255]) ?>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali ke Daftar', ['keuangan/sodaqoh'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
