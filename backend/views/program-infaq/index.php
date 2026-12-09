<?php

use backend\assets\AdminTableAsset;
use yii\helpers\{Html, Url};

$kas = $cash === 'MUDA_MUDI' ? $cash : null;
$this->title = $section === 'program' ? 'Program Infaq' : 'Infaq Pengajian';
if ($kas) {
    $this->title = 'Infaq Pengajian Generus';
}
AdminTableAsset::register($this);
?>
<?php if ($kas): ?>
    <?= $this->render('/keuangan/_nav-muda-mudi', ['active' => 'pengajian']) ?>
<?php else: ?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Program Infaq', ['program-infaq/index'], ['class'=>$section === 'program' ? 'btn btn-primary' : 'btn btn-outline-primary']) ?>
    <?= Html::a('Infaq Pengajian', ['program-infaq/pengajian'], ['class'=>$section === 'pengajian' ? 'btn btn-primary' : 'btn btn-outline-primary']) ?>
    <?= Html::a('Penyaluran Berjenjang', ['keuangan/penyaluran'], ['class'=>'btn btn-outline-secondary']) ?>
    <?php if ($section === 'program'): ?>
        <?= Html::a('Buat Program', ['program-infaq/form'], ['class'=>'btn btn-outline-primary ms-md-auto']) ?>
    <?php endif ?>
</div>
<?php endif ?>
<div class="card">
    <div class="card-body">
        <p id="admin-table-status" class="text-secondary" role="status">Memuat data…</p>
        <div class="table-responsive">
            <table class="table table-vcenter w-100" data-admin-table="<?= Html::encode(Url::to(['program-infaq/data','section'=>$section,'kas'=>$kas])) ?>">
                <thead><tr>
                    <?php foreach ($columns as $name => $label): ?>
                        <th scope="col" data-field="<?= Html::encode($name) ?>"><?= Html::encode($label) ?></th>
                    <?php endforeach ?>
                    <th scope="col" data-field="actions">Aksi</th>
                </tr></thead>
            </table>
        </div>
    </div>
</div>
