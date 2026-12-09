<?php

use backend\assets\AdminTableAsset;
use yii\helpers\{Html, Url};

$this->title = $mudaMudi ? 'Musyawarah Muda-Mudi' : 'Agenda Musyawarah';
AdminTableAsset::register($this);
?>
<div class="card">
    <div class="card-header justify-content-between">
        <h3 class="card-title">Daftar Agenda</h3>
        <?php if ($canManage): ?>
            <?= Html::a('Tambah Agenda', ['sekretaris/create'] + $params, ['class' => 'btn btn-primary']) ?>
        <?php endif ?>
    </div>
    <div class="card-body">
        <p id="admin-table-status" class="text-secondary" role="status">Memuat daftar agenda…</p>
        <div class="table-responsive">
            <table class="table table-vcenter table-hover w-100"
                data-admin-table="<?= Html::encode(Url::to(['sekretaris/data'] + $params)) ?>" data-order-desc="4">
                <thead>
                    <tr>
                        <?php foreach ($columns as $field => $label): ?>
                            <th scope="col" data-field="<?= Html::encode($field) ?>"><?= Html::encode($label) ?></th>
                        <?php endforeach ?>
                        <th scope="col" data-field="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
