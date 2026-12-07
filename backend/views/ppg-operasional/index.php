<?php

use backend\assets\AdminTableAsset;
use yii\helpers\{Html, Url};

$this->title = 'Kelas PPG';
AdminTableAsset::register($this);
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between">
        <h2 class="card-title">Daftar Kelas</h2>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($monitoring): ?>
                <?= Html::a('Monitoring Capaian', ['ppg-laporan/monitoring', 'periode' => $period?->id], ['class' => 'btn btn-outline-primary']) ?>
            <?php endif ?>
            <?php if ($global): ?>
                <?= Html::a('Periode PPG', ['ppg-operasional/periode'], ['class' => 'btn btn-outline-primary']) ?>
            <?php endif ?>
            <?php if ($manage && $period?->is_active): ?>
                <?= Html::a('Tambah Kelas', ['ppg-operasional/kelas-form'], ['class' => 'btn btn-primary']) ?>
            <?php endif ?>
        </div>
    </div>
    <div class="card-body">
        <?php if ($periods): ?>
            <?= Html::beginForm(['ppg-operasional/index'], 'get', ['class' => 'd-flex flex-wrap gap-2 align-items-center mb-3']) ?>
            <?= Html::label('Periode', 'periode', ['class' => 'form-label mb-0']) ?>
            <?= Html::dropDownList('periode', $period?->id, $periods, ['id' => 'periode', 'class' => 'form-select w-auto']) ?>
            <?= Html::submitButton('Tampilkan', ['class' => 'btn btn-outline-primary']) ?>
            <?= Html::endForm() ?>
        <?php else: ?>
            <p class="text-secondary">Daftar kelas tersedia setelah Superadmin mengatur periode PPG.</p>
        <?php endif ?>
        <p id="admin-table-status" role="status" class="text-secondary">Memuat daftar data…</p>
        <div class="table-responsive">
            <table class="table table-vcenter table-hover w-100"
                data-admin-table="<?= Html::encode(Url::to(['ppg-operasional/data', 'periode' => $period?->id])) ?>">
                <thead><tr>
                    <?php foreach (['jenjang' => 'Jenjang', 'kelompok' => 'Kelompok', 'wali' => 'Wali kelas',
                        'muballigh' => 'Muballigh', 'jumlah' => 'Jumlah generus', 'actions' => 'Aksi'] as $field => $label): ?>
                        <th scope="col" data-field="<?= Html::encode($field) ?>"><?= Html::encode($label) ?></th>
                    <?php endforeach ?>
                </tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
