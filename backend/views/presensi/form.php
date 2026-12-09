<?php

use backend\assets\TerritoryFormAsset;
use yii\helpers\{Html, Url};

$this->title = $schedule->isNewRecord ? 'Tambah Jadwal Pengajian' : 'Edit Jadwal Pengajian';
TerritoryFormAsset::register($this);
$this->registerJsFile(Url::base() . '/js/jadwal-materi.js?v=2', ['depends' => [TerritoryFormAsset::class]]);
$canChooseGenerus = isset($types['GENERUS']) && ($schedule->isNewRecord || $schedule->jenis_agenda === 'GENERUS');
if ($canChooseGenerus) {
    $this->registerJsFile(Url::base() . '/js/presensi-generus.js?v=2', ['depends' => [TerritoryFormAsset::class]]);
}
$route = $schedule->isNewRecord ? ['presensi/schedule'] : ['presensi/update', 'id' => $schedule->id];
$speakerOptions = $schedule->isNewRecord ? ['presensi/speaker-options'] : ['presensi/speaker-options', 'id' => $schedule->id];
$labels = ['DAERAH' => 'Daerah', 'DESA' => 'Desa', 'KELOMPOK' => 'Kelompok'];
?>
<div class="card admin-form">
    <?= Html::beginForm($route, 'post', ['id' => 'jadwal-pengajian', 'data-territory-form' => !$fixedScope,
        'data-speaker-options' => Url::to($speakerOptions)]) ?>
    <?= Html::hiddenInput('materi_dikirim', '1') ?>
    <?= Html::hiddenInput('materi_json', '') ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <div class="row g-3">
            <div class="col-md-6">
                <?php if ($schedule->isNewRecord && count($types) > 1): ?>
                    <?= Html::label('Jenis agenda','jenis_agenda',['class'=>'form-label required']) ?>
                    <?= Html::dropDownList('jenis_agenda',$data['jenis_agenda'],$types,['id'=>'jenis_agenda','class'=>'form-select','required'=>true]) ?>
                <?php else: ?>
                    <?= Html::hiddenInput('jenis_agenda',$data['jenis_agenda']) ?>
                    <div class="form-label">Jenis agenda</div>
                    <div class="form-control-plaintext"><?= Html::encode($types[$data['jenis_agenda']] ?? '') ?></div>
                <?php endif ?>
            </div>
            <?php if ($fixedScope): ?>
                <?php foreach (['tingkat','daerah_id','desa_id','kelompok_id'] as $field): ?>
                    <?= Html::hiddenInput($field,$data[$field]) ?>
                <?php endforeach ?>
                <div class="col-md-6"><div class="form-label">Wilayah agenda</div>
                    <div class="form-control-plaintext"><?= Html::encode($role->scopeLabel()) ?></div>
                </div>
            <?php else: ?>
                <div class="col-md-6">
                    <?= Html::label('Tingkat pengajian', 'tingkat', ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList('tingkat', $data['tingkat'], array_intersect_key($labels, $levels), [
                        'id' => 'tingkat', 'class' => 'form-select', 'required' => true, 'data-territory-scope' => true,
                    ]) ?>
                </div>
                <?= $this->render('/shared/_territory', ['level' => $data['tingkat'], 'data' => $data, 'territories' => $territories]) ?>
            <?php endif ?>
            <div class="col-12">
                <?php if ($fixedScope && $data['tingkat'] === 'KELOMPOK'): ?>
                    <?= Html::hiddenInput('lokasi_masjid_id',$data['lokasi_masjid_id']) ?>
                    <div class="form-label">Lokasi masjid</div>
                    <div class="form-control-plaintext"><?= Html::encode($places[$data['lokasi_masjid_id']] ?? '—') ?></div>
                <?php else: ?>
                    <?= Html::label('Lokasi masjid', 'lokasi_masjid_id', ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList('lokasi_masjid_id', $data['lokasi_masjid_id'], $places, [
                        'id' => 'lokasi_masjid_id', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih lokasi masjid',
                        'data-location-filter' => !$fixedScope, 'options' => $placeAttributes,
                    ]) ?>
                <?php endif ?>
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

        <?php if ($canChooseGenerus): ?>
            <section class="border-top mt-4 pt-3" data-generus-selection <?= $data['jenis_agenda'] === 'GENERUS' ? '' : 'hidden' ?>>
                <h3>Peserta Generus</h3>
                <?php if (!$hasActivePeriod): ?><p class="text-secondary">Aktifkan periode PPG untuk memilih peserta baru.</p><?php endif ?>
                <div class="row g-3">
                    <div class="col-md-4">
                        <?= Html::label('Filter jenjang PPG','jenjang-generus',['class'=>'form-label']) ?>
                        <?= Html::dropDownList('jenjang_generus[]', $selectedJenjang, $jenjang, [
                            'id'=>'jenjang-generus', 'class'=>'form-select', 'multiple'=>true,
                            'disabled'=>$data['jenis_agenda'] !== 'GENERUS', 'aria-describedby'=>'jenjang-generus-hint',
                        ]) ?>
                        <div id="jenjang-generus-hint" class="form-hint">Kosongkan untuk menampilkan semua jenjang.</div>
                    </div>
                    <div class="col-md-8">
                        <?= Html::label('Pilih peserta','peserta-generus',['class'=>'form-label required']) ?>
                        <?= Html::dropDownList('peserta_generus[]',array_column($selected,'id'),array_column($selected,'text','id'),[
                            'id'=>'peserta-generus','class'=>'form-select','multiple'=>true,'required'=>$data['jenis_agenda'] === 'GENERUS',
                            'disabled'=>$data['jenis_agenda'] !== 'GENERUS','data-options'=>Url::to(['presensi/generus-options']),
                        ]) ?>
                        <?= Html::hiddenInput('peserta_generus_json','') ?>
                    </div>
                </div>
            </section>
        <?php endif ?>

        <div class="border-top mt-4 pt-3">
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                <h3 class="mb-0">Materi dan Pemateri <span class="text-secondary fw-normal">(opsional)</span></h3>
                <button type="button" class="btn btn-outline-primary" data-add-material>Tambah Materi</button>
            </div>
            <p class="text-secondary mb-0" data-empty-materials <?= $materials ? 'hidden' : '' ?>>Belum ada materi.</p>
            <div data-material-list>
                <?php foreach ($materials as $index => $row): ?>
                    <?= $this->render('_materi_form_row', compact('index', 'row', 'speakers', 'mubalighLabels')) ?>
                <?php endforeach ?>
            </div>
            <template data-material-template>
                <?= $this->render('_materi_form_row', ['index' => 0, 'row' => [], 'speakers' => [], 'mubalighLabels' => []]) ?>
            </template>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Jadwal', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali ke Daftar', ['presensi/index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
