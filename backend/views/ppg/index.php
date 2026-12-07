<?php

use backend\assets\AdminTableAsset;
use yii\helpers\{Html, Url};

$this->title = 'Kurikulum & Evaluasi PPG';
AdminTableAsset::register($this);
$filtered = in_array($bagian, ['target', 'indikator'], true);
$target = $bagian === 'target';
$base = ['ppg/index', 'bagian' => $bagian];
$add = $target ? ['ppg/target-form'] : ['ppg/master-form', 'bagian' => $bagian];
?>
<nav class="nav nav-tabs mb-3" aria-label="Bagian PPG">
    <?php foreach ($tabs as $code => $label): ?>
        <?= Html::a($label, ['ppg/index', 'bagian' => $code] + $selected, [
            'class' => 'nav-link' . ($bagian === $code ? ' active' : ''),
            'aria-current' => $bagian === $code ? 'page' : null,
        ]) ?>
    <?php endforeach ?>
</nav>

<?php if ($filtered && $version && $version['status'] === 'DRAF'): ?>
    <div class="alert alert-info" role="status">
        Versi ini masih draf.
        <?php if ($version['kode_versi'] === 'PPG-2022-DRAF-1'): ?>Contoh PAUD dan Praremaja 1 perlu dicocokkan dengan pedoman yang digunakan PPG.<?php endif ?>
    </div>
<?php endif ?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between">
        <div>
            <h2 class="card-title"><?= Html::encode($tabs[$bagian]) ?></h2>
            <?php if ($target): ?>
                <div class="text-secondary"><?= Html::encode($context['level'] === 'ACUAN' ? 'Acuan PPG' : $role->scopeLabel()) ?></div>
            <?php endif ?>
        </div>
        <?php if ($canAdd): ?>
            <?= Html::a($target ? 'Tambah Target' : ('Tambah ' . ['indikator' => 'Indikator', 'materi' => 'Materi', 'versi' => 'Versi'][$bagian]),
                $add + ($filtered ? $selected : []), ['class' => 'btn btn-primary']) ?>
        <?php endif ?>
    </div>
    <div class="card-body">
        <?php if ($filtered): ?>
            <?= Html::beginForm($base, 'get', ['class' => 'row g-3 align-items-end mb-3']) ?>
            <?php foreach (['versi' => 'Versi kurikulum', 'jenjang' => 'Jenjang', 'semester' => 'Semester'] as $field => $label):
                $choices = $lists[['versi' => 'kurikulum_id', 'jenjang' => 'jenjang_kode', 'semester' => 'semester'][$field]];
                ?>
                <div class="col-sm-6 col-lg-3">
                    <?= Html::label($label, $field, ['class' => 'form-label']) ?>
                    <?= Html::dropDownList($field, $selected[$field], $choices, [
                        'id' => $field, 'class' => 'form-select', 'prompt' => $field === 'versi' ? null : 'Semua',
                    ]) ?>
                </div>
            <?php endforeach ?>
            <div class="col-sm-6 col-lg-3">
                <?= Html::submitButton('Terapkan Filter', ['class' => 'btn btn-outline-primary']) ?>
            </div>
            <?= Html::endForm() ?>
        <?php endif ?>
        <p id="admin-table-status" class="text-secondary" role="status">Memuat daftar data…</p>
        <div class="table-responsive">
            <table class="table table-vcenter table-hover w-100"
                data-admin-table="<?= Html::encode(Url::to(['ppg/data', 'bagian' => $bagian] + ($filtered ? $selected : []))) ?>">
                <thead><tr>
                    <?php foreach ($columns as $field => $label): ?>
                        <th scope="col" data-field="<?= Html::encode($field) ?>"><?= Html::encode($label) ?></th>
                    <?php endforeach ?>
                    <th scope="col" data-field="actions">Aksi</th>
                </tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
