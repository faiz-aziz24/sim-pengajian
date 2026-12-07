<?php

use yii\helpers\Html;

$this->title = 'Lembar Prestasi · ' . $member['nama_lengkap'];
$pdf = ['ppg-laporan/rapor-pdf', 'kelas' => $class->id, 'anggota' => $member['id']];
$number = static fn ($value) => $value === null ? '—' : number_format($value, 2, ',', '.');
?>
<div class="mb-3"><?= Html::a('‹ Kembali ke Kelas', ['ppg-operasional/kelas', 'id' => $class->id]) ?></div>
<div class="card mb-3">
    <div class="card-header justify-content-between flex-wrap gap-2">
        <div>
            <h2 class="card-title"><?= Html::encode($report['level'] . ' · ' . $class->kelompok->nama_kelompok) ?></h2>
            <div class="text-secondary"><?= Html::encode($class->periode->label) ?></div>
        </div>
        <?= Html::a($report['complete'] ? 'Unduh PDF Rapor' : 'Unduh PDF Draf', $pdf, ['class' => 'btn btn-primary']) ?>
    </div>
    <?php if (!$report['complete']): ?>
        <p class="card-body mb-0 text-secondary">Lengkapi nilai indikator di kelima aspek untuk memperoleh predikat dan mencetak rapor lengkap.</p>
    <?php endif ?>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th scope="col">Aspek</th><th scope="col">Indikator terisi</th><th scope="col">Rata-rata</th></tr></thead>
            <tbody>
                <?php foreach ($report['domains'] as $domain): ?>
                    <tr><th scope="row"><?= Html::encode($domain['name']) ?></th>
                        <td><?= $domain['filled'] ?> / <?= count($domain['rows']) ?></td><td><?= $number($domain['average']) ?></td></tr>
                <?php endforeach ?>
            </tbody>
            <tfoot><tr><th scope="row">Predikat keseluruhan</th><td><?= Html::encode($report['predicate'] ?? 'Belum lengkap') ?></td>
                <td><?= $number($report['average']) ?></td></tr></tfoot>
        </table>
    </div>
</div>
<section class="card mb-3">
    <div class="card-header"><h2 class="card-title">Presensi Pengajian</h2></div>
    <div class="table-responsive">
        <?= $this->render('_presensi', ['totals' => $report['presensi'], 'tableClass' => 'table table-vcenter card-table']) ?>
    </div>
</section>
<div class="card">
    <div class="card-header"><h2 class="card-title">Catatan dan Tanda Tangan</h2></div>
    <?= Html::beginForm($route, 'post') ?>
    <?= Html::hiddenInput('revisi', $revision) ?>
    <div class="card-body">
        <?= Html::errorSummary($note, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <div class="row g-3">
            <?php foreach ($note->attributeLabels() as $field => $label):
                $textarea = $field === 'catatan';
                $options = ['id' => $field, 'class' => 'form-control', 'readonly' => !$editable, 'maxlength' => $textarea ? 3000 : 100];
                ?>
                <div class="<?= $textarea ? 'col-12' : 'col-md-6' ?>">
                    <?= Html::label($label, $field, ['class' => 'form-label']) ?>
                    <?= $textarea ? Html::textarea($field, $note->$field, $options + ['rows' => 5])
                        : Html::textInput($field, $note->$field, $options) ?>
                </div>
            <?php endforeach ?>
        </div>
        <p class="form-hint mb-0 mt-2">Nama orang tua/wali dan Ketua PPG boleh dikosongkan untuk diisi saat penandatanganan.</p>
    </div>
    <?php if ($editable): ?>
        <div class="card-footer"><?= Html::submitButton('Simpan Catatan', ['class' => 'btn btn-primary']) ?></div>
    <?php endif ?>
    <?= Html::endForm() ?>
</div>
