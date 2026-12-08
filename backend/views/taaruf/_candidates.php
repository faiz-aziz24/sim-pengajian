<?php

use backend\assets\TerritoryFormAsset;
use common\services\TaarufService;
use yii\helpers\{Html, Url};

TerritoryFormAsset::register($this);
$this->registerJsFile(Url::base() . '/js/taaruf-calon.js?v=5', ['depends' => [TerritoryFormAsset::class]]);
$this->registerCss('
    #taaruf-rekomendasi .select2-selection--single { height: auto; min-height: 2.25rem; }
    #taaruf-rekomendasi .select2-selection__rendered { white-space: normal; overflow-wrap: anywhere; line-height: 1.4; padding-block: .42rem; }
    #taaruf-rekomendasi .select2-selection__arrow { min-height: 2.1rem; }
');
$groups = [
    ['pria_jamaah_id', 'Calon pria', 'L', $male],
    ['wanita_jamaah_id', 'Calon wanita', 'P', $female],
];
?>
<div class="alert alert-warning">Akses terbatas untuk petugas Ta’aruf sesuai cakupan wilayah. Calon tampil dengan persetujuan, foto aktif, dan kriteria pribadi lengkap. Jaga kerahasiaan data calon.</div>
<div class="card mb-3">
    <div class="card-header"><h2 class="card-title">Buat Rekomendasi</h2></div>
    <?= Html::beginForm(['taaruf/create'], 'post', ['id' => 'taaruf-rekomendasi']) ?>
    <div class="card-body">
        <p class="text-secondary">Pilih salah satu calon untuk melihat calon pasangan berdasarkan persentase kecocokan. Kosongkan kedua pilihan untuk melihat semua calon.</p>
        <p class="text-secondary">Setelah rekomendasi dibuat, kedua calon dikelola melalui Timeline Proses Rahasia. Calon yang masih memenuhi syarat bisa dipilih kembali setelah proses dibatalkan.</p>
        <div class="row g-3 mb-3">
            <?php foreach ($groups as [$field, $label, $gender, $page]):
                $choices = [];
                foreach ($page['rows'] as $candidate) {
                    $choices[$candidate['id']] = TaarufService::optionLabel($candidate);
                }
                ?>
                <div class="col-md-6">
                    <?= Html::label($label, $field, ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList($field, null, $choices, [
                        'id' => $field, 'class' => 'form-select', 'prompt' => 'Pilih ' . strtolower($label), 'required' => true,
                        'data-taaruf-calon' => Url::to(['taaruf/candidate-options', 'gender' => $gender]),
                        'data-gender' => $gender,
                    ]) ?>
                </div>
            <?php endforeach ?>
        </div>
        <?= Html::submitButton('Buat Rekomendasi', ['class' => 'btn btn-primary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
<p class="text-secondary">Skor gabungan memakai 35% Presensi, 35% Capaian Mengaji, dan 30% Kedisiplinan Shodaqoh.</p>
<section class="card" data-taaruf-panel data-source="<?= Html::encode(Url::to(['taaruf/candidate-list'])) ?>">
    <div class="card-header"><h2 class="card-title" data-taaruf-list-title>Daftar Calon</h2></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Calon</th><th>Jenis kelamin</th><th>Presensi</th><th>Materi (%)</th><th>Shodaqoh</th><th>Skor</th><th>Aksi</th></tr></thead>
            <tbody><?= $this->render('_candidate_rows', ['rows' => $candidates['rows']]) ?></tbody>
        </table>
    </div>
    <div class="card-footer">
        <p data-taaruf-panel-status role="status" class="text-secondary mb-1" <?= $candidates['rows'] ? 'hidden' : '' ?>>Belum ada calon yang tersedia.</p>
        <?= Html::button('Muat Calon Berikutnya', [
            'class' => 'btn btn-outline-primary btn-sm', 'data-taaruf-more' => (string) ($candidates['nextOffset'] ?? ''),
            'hidden' => $candidates['nextOffset'] === null,
        ]) ?>
    </div>
</section>
