<?php

use backend\assets\AdminTableAsset;
use yii\helpers\{Html, Url};

$this->title = 'Jamaah';
AdminTableAsset::register($this);
?>
<div class="card">
    <div class="card-header d-flex justify-content-between flex-wrap gap-2">
        <h2 class="card-title"><?= Html::encode($role->scopeLabel()) ?></h2>
        <?php if ($canEdit): ?>
            <?= Html::a('Tambah Jamaah', ['jamaah/form'], ['class' => 'btn btn-primary']) ?>
        <?php endif ?>
    </div>
    <div class="card-body">
        <p id="admin-table-status" class="text-secondary" role="status">Memuat daftar data…</p>
        <div class="table-responsive">
            <table class="table table-vcenter table-hover w-100" data-admin-table="<?= Html::encode(Url::to(['jamaah/data'])) ?>">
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
