<?php

use backend\assets\TerritoryFormAsset;
use common\models\OperatorRoles;
use yii\helpers\{Html, Json, Url};

$this->title = ($model->isNewRecord ? 'Tambah ' : 'Edit ') . 'Peran Operator';
TerritoryFormAsset::register($this);
$route = ['admin/form', 'entity' => 'role'];
if (!$model->isNewRecord) {
    $route['id'] = $model->id;
}
$roleTypes = array_combine(array_keys($scopesByRole), array_map(
    static fn ($role) => in_array($role, [...OperatorRoles::MUBALIGH_TYPES, ...OperatorRoles::AGENDA_ROLES, 'BENDAHARA', 'BENDAHARA_MUDA_MUDI'], true)
        ? OperatorRoles::typeLabel($role) : str_replace('_', ' ', $role),
    array_keys($scopesByRole)
));
$scopes = ['DAERAH' => 'Daerah', 'DESA' => 'Desa', 'KELOMPOK' => 'Kelompok', 'GLOBAL' => 'Global'];
$scopes = array_intersect_key($scopes, array_flip(array_merge(...array_values($scopesByRole))));
$allowed = $scopesByRole[$model->role_type] ?? [];
$scopeOptions = [];
foreach ($scopes as $level => $label) {
    $scopeOptions[$level] = ['disabled' => !in_array($level, $allowed, true)];
}
$jamaah = $model->jamaah;
$selected = $jamaah ? [
    $jamaah->id => $jamaah->nama_lengkap . ' · ' . $jamaah->kelompok->nama_kelompok . ' · ' . $jamaah->kelompok->desa->nama_desa,
] : [];
?>
<div class="card admin-form">
    <?= Html::beginForm($route, 'post', ['id' => 'peran-operator', 'data-territory-form' => true,
        'data-role-scopes' => Json::encode($scopesByRole)]) ?>
    <div class="card-body">
        <?= Html::errorSummary($model, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <div class="row g-3">
            <div class="col-sm-6">
                <?= Html::label('Peran', 'role_type', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('role_type', $model->role_type, $roleTypes, [
                    'id' => 'role_type', 'class' => 'form-select', 'prompt' => 'Pilih peran', 'required' => true,
                ]) ?>
            </div>
            <div class="col-sm-6">
                <?= Html::label('Cakupan', 'scope_level', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('scope_level', $model->scope_level, $scopes, [
                    'id' => 'scope_level', 'class' => 'form-select', 'prompt' => 'Pilih cakupan', 'required' => true,
                    'data-territory-scope' => true, 'aria-describedby' => 'cakupan-hint',
                    'options' => $scopeOptions,
                ]) ?>
                <div id="cakupan-hint" class="form-hint">Semua peran satu akun memakai cakupan dan wilayah yang sama. Penugasan Kyai mengikuti jenjang wilayah.</div>
            </div>
            <?= $this->render('/shared/_territory', ['level' => $model->scope_level, 'data' => $data, 'territories' => $territories]) ?>
            <div class="col-12">
                <?= Html::label('Akun jamaah', 'jamaah_id', ['class' => 'form-label required']) ?>
                <?= Html::dropDownList('jamaah_id', $model->jamaah_id, $selected, [
                    'id' => 'jamaah_id', 'class' => 'form-select', 'prompt' => '', 'required' => true,
                    'data-source' => Url::to(['admin/role-jamaah']), 'aria-describedby' => 'akun-jamaah-hint',
                ]) ?>
                <div id="akun-jamaah-hint" class="form-hint" role="status" data-directory-hint>Lengkapi wilayah untuk mencari akun jamaah.</div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Peran', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali ke Daftar', ['admin/index', 'entity' => 'role'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
