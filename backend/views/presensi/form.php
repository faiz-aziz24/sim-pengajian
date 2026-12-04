<?php

use backend\assets\TerritoryFormAsset;
use yii\helpers\{Html, Url};

$this->title = $schedule->isNewRecord ? 'Tambah Jadwal Pengajian' : 'Edit Jadwal Pengajian';
TerritoryFormAsset::register($this);
$this->registerJsFile(Url::base() . '/js/jadwal-materi.js', ['depends' => [TerritoryFormAsset::class]]);
$route = $schedule->isNewRecord ? ['presensi/schedule'] : ['presensi/update', 'id' => $schedule->id];
$labels = ['DAERAH' => 'Daerah', 'DESA' => 'Desa', 'KELOMPOK' => 'Kelompok'];
?>
<div class="card admin-form">
    <?= Html::beginForm($route, 'post', ['id' => 'jadwal-pengajian', 'data-territory-form' => true]) ?>
    <?= Html::hiddenInput('materi_dikirim', '1') ?>
    <?= Html::hiddenInput('materi_json', '') ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <div class="row g-3">
            <div class="col-12">
                <?= Html::label('Tingkat pengajian', 'tingkat', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('tingkat', $data['tingkat'], array_intersect_key($labels, $levels), [
                    'id' => 'tingkat', 'class' => 'form-select', 'required' => true, 'data-territory-scope' => true,
                ]) ?>
            </div>
            <?= $this->render('/shared/_territory', ['level' => $data['tingkat'], 'data' => $data, 'territories' => $territories]) ?>
            <div class="col-12">
                <?= Html::label('Lokasi masjid', 'lokasi_masjid_id', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('lokasi_masjid_id', $data['lokasi_masjid_id'], $places, [
                    'id' => 'lokasi_masjid_id', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih lokasi masjid',
                    'data-location-filter' => true, 'options' => $placeAttributes,
                ]) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Judul kegiatan', 'judul_kegiatan', ['class' => 'form-label required']) ?>
                <?= Html::textInput('judul_kegiatan', $data['judul_kegiatan'], [
                    'id' => 'judul_kegiatan', 'class' => 'form-control', 'required' => true, 'maxlength' => 150,
                ]) ?>
            </div>
            <?php foreach (['waktu_mulai' => 'Mulai', 'waktu_selesai' => 'Selesai'] as $field => $label): ?>
                <div class="col-sm-6">
                    <?= Html::label($label, $field, ['class' => 'form-label required']) ?>
                    <?= Html::input('datetime-local', $field, str_replace(' ', 'T', substr((string) $data[$field], 0, 19)), [
                        'id' => $field, 'class' => 'form-control', 'required' => true, 'step' => 1,
                    ]) ?>
                </div>
            <?php endforeach ?>
        </div>

        <div class="border-top mt-4 pt-3">
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                <h3 class="mb-0">Materi dan Pemateri <span class="text-secondary fw-normal">(opsional)</span></h3>
                <button type="button" class="btn btn-outline-primary" data-add-material>Tambah Materi</button>
            </div>
            <p class="text-secondary mb-0" data-empty-materials <?= $materials ? 'hidden' : '' ?>>Belum ada materi.</p>
            <div data-material-list>
                <?php foreach ($materials as $index => $row): ?>
                    <?= $this->render('_materi_form_row', compact('index', 'row', 'speakers')) ?>
                <?php endforeach ?>
            </div>
            <template data-material-template>
                <?= $this->render('_materi_form_row', ['index' => 0, 'row' => [], 'speakers' => $speakers]) ?>
            </template>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Jadwal', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali ke Daftar', ['presensi/index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
