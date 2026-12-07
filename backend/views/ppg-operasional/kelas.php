<?php

use backend\assets\TerritoryFormAsset;
use yii\helpers\{Html, Url};

$this->title = $label . ' · ' . $class->kelompok->nama_kelompok;
if ($manage) {
    TerritoryFormAsset::register($this);
    $this->registerJsFile(Url::base() . '/js/ppg-plotting.js', ['depends' => [TerritoryFormAsset::class]]);
}
?>
<?= $this->render('_tabs', ['class' => $class, 'tab' => 'kelas']) ?>
<div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between gap-2">
        <h2 class="card-title">Ringkasan Kelas</h2>
        <?php if ($manage): ?>
            <?= Html::a('Edit Pengampu', ['ppg-operasional/kelas-form', 'id' => $class->id], ['class' => 'btn btn-outline-primary']) ?>
        <?php endif ?>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Periode</dt><dd class="col-sm-9"><?= Html::encode($class->periode->label) ?></dd>
            <dt class="col-sm-3">Wali kelas</dt><dd class="col-sm-9"><?= Html::encode($staff[$class->wali_id] ?? 'Belum ditugaskan') ?></dd>
            <dt class="col-sm-3">Muballigh pengampu</dt><dd class="col-sm-9"><?= Html::encode($staff[$class->muballigh_id] ?? 'Belum ditugaskan') ?></dd>
            <dt class="col-sm-3">Acuan kelas</dt><dd class="col-sm-9"><?= (int) $counts['target'] ?> target dan <?= (int) $counts['indikator'] ?> indikator</dd>
        </dl>
        <?php if ($refresh): ?>
            <?= Html::a('Perbarui Acuan Kelas', ['ppg-operasional/ambil-acuan', 'id' => $class->id], [
                'class' => 'btn btn-outline-secondary mt-2',
                'data' => ['method' => 'post', 'confirm' => 'Gunakan target efektif dan indikator master terbaru untuk kelas ini?'],
            ]) ?>
            <p class="form-hint mb-0">Acuan dapat diperbarui sampai jurnal, progres, atau nilai mulai dicatat.</p>
        <?php endif ?>
    </div>
</div>
<div class="card">
    <div class="card-header"><h2 class="card-title">Plotting Generus</h2></div>
    <?php if ($manage): ?>
        <?= Html::beginForm(['ppg-operasional/plot', 'id' => $class->id], 'post', ['class' => 'card-body']) ?>
        <div class="row g-2 align-items-end">
            <div class="col-sm">
                <?= Html::label('Jamaah', 'jamaah', ['class' => 'form-label']) ?>
                <?= Html::dropDownList('jamaah[]', [], [], [
                    'id' => 'jamaah', 'class' => 'form-select', 'multiple' => true, 'required' => true,
                    'data-ppg-members' => Url::to(['ppg-operasional/jamaah-options', 'kelas' => $class->id]),
                ]) ?>
            </div>
            <div class="col-sm-auto"><?= Html::submitButton('Tambahkan ke Kelas', ['class' => 'btn btn-primary']) ?></div>
        </div>
        <div class="form-hint">Pilihan berisi jamaah aktif berstatus Belum Menikah yang belum masuk kelas pada semester ini.</div>
        <?= Html::endForm() ?>
    <?php endif ?>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Nama generus</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($members as $member): ?>
                <tr>
                    <td><?= Html::encode($member['nama_lengkap']) ?></td>
                    <td>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <?= Html::a('Lembar Rapor', ['ppg-laporan/rapor', 'kelas' => $class->id, 'anggota' => $member['id']],
                                ['class' => 'btn btn-sm btn-outline-primary']) ?>
                            <?php if ($manage && !isset($protected[$member['id']])): ?>
                                <?= Html::a('Keluarkan', ['ppg-operasional/keluarkan', 'id' => $class->id, 'anggota' => $member['id']], [
                                    'class' => 'btn btn-sm btn-outline-danger',
                                    'data' => ['method' => 'post', 'confirm' => 'Keluarkan jamaah ini dari kelas?'],
                                ]) ?>
                            <?php endif ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$members): ?><tr><td colspan="2" class="text-secondary">Belum ada anggota kelas.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
