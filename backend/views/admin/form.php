<?php

use backend\models\AdminMaster;
use yii\helpers\Html;
use yii\validators\RangeValidator;

$this->title = ($model->isNewRecord ? 'Tambah ' : 'Edit ') . $master['label'];
$route = ['admin/form', 'entity' => $entity];
if (!$model->isNewRecord) {
    $route['id'] = $model->id;
}
$listRoute = ['admin/index', 'entity' => $entity];
$flags = ['is_berpenghasilan', 'is_ready_taaruf', 'is_penceramah_luar', 'is_active'];
$textareas = ['alamat_masjid', 'catatan', 'deskripsi'];
?>
<div class="card mb-3 admin-form">
    <?= Html::beginForm($route, 'post') ?>
    <div class="card-body">
        <?= Html::errorSummary($model, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <div class="row g-3">
            <?php if ($entity === 'pos'): ?>
                <div class="col-sm-6">
                    <?= Html::label('Kode pos', 'kode_pos', ['class' => 'form-label']) ?>
                    <?= Html::textInput('kode_pos', $model->kode_pos, [
                        'id' => 'kode_pos', 'class' => 'form-control', 'readonly' => true,
                        'placeholder' => 'Otomatis saat disimpan',
                    ]) ?>
                </div>
            <?php endif ?>
            <?php if (in_array($entity, ['kelompok', 'jamaah'], true)): ?>
                <div class="<?= $entity === 'jamaah' ? 'col-md-4' : 'col-sm-6' ?>">
                    <?= Html::label('Daerah', 'daerah_id', ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList('daerah_id', $selectedDaerah, $options['daerah_id'], [
                        'id' => 'daerah_id', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih Daerah',
                    ]) ?>
                </div>
            <?php endif ?>
            <?php if ($entity === 'jamaah'): ?>
                <div class="col-md-4">
                    <?= Html::label('Desa', 'desa_id', ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList('desa_id', $selectedDesa, $options['desa_id'], [
                        'id' => 'desa_id', 'class' => 'form-select', 'required' => true, 'prompt' => 'Pilih Desa',
                        'data-filtered-by' => 'daerah_id', 'data-parent-label' => 'Daerah', 'data-option-label' => 'Desa',
                        'options' => $optionAttributes['desa_id'] ?? [],
                    ]) ?>
                </div>
            <?php endif ?>
            <?php foreach ($master['fields'] as $field => $label):
                $fullWidth = in_array($field, $textareas, true);
                $jamaahGroup = $entity === 'jamaah' && $field === 'kelompok_id';
                $width = $fullWidth ? 'col-12' : 'col-sm-6';
                $required = $model->isAttributeRequired($field) || ($field === 'username' && $model->isNewRecord);
                $posDaerah = $entity === 'pos' && $field === 'daerah_id';
                $legacyScope = $posDaerah && $model->hasLegacyScope();
                if ($posDaerah) {
                    $required = !$legacyScope && ($model->isNewRecord || $model->getOldAttribute('daerah_id') !== null);
                }
                $input = ['id' => $field, 'class' => 'form-control', 'required' => $required];
                if ($jamaahGroup) {
                    $width = 'col-md-4';
                    $input += ['data-filtered-by' => 'desa_id', 'data-parent-label' => 'Desa', 'data-option-label' => 'Kelompok'];
                } elseif ($entity === 'kelompok' && $field === 'desa_id') {
                    $input += ['data-filtered-by' => 'daerah_id', 'data-parent-label' => 'Daerah', 'data-option-label' => 'Desa'];
                }
                $value = $model->$field;
                $choices = $options[$field] ?? null;
                if ($field === 'jenis_kelamin') {
                    $choices = ['L' => 'Laki-laki', 'P' => 'Perempuan'];
                } elseif (in_array($field, $flags, true)) {
                    $choices = [1 => 'Ya', 0 => 'Tidak'];
                } elseif ($choices === null) {
                    foreach ($model->getActiveValidators($field) as $validator) {
                        if ($validator instanceof RangeValidator) {
                            $choices = array_combine($validator->range, array_map(
                                static fn (string $item) => str_replace('_', ' ', $item),
                                $validator->range
                            ));
                            break;
                        }
                    }
                }
                ?>
                <div class="<?= $width ?>">
                    <?= Html::label($label, $field, ['class' => 'form-label' . ($required ? ' required' : '')]) ?>
                    <?php if ($legacyScope): ?>
                        <?= Html::textInput($field, $model->daerah?->nama_daerah ?? $model->desa?->daerah?->nama_daerah
                            ?? $model->kelompok?->desa?->daerah?->nama_daerah ?? '—', $input + ['disabled' => true]) ?>
                        <div class="form-hint">Pos lama ini menggunakan cakupan Desa atau Kelompok yang tersimpan.</div>
                    <?php elseif ($choices !== null): ?>
                        <?= Html::dropDownList($field, $value, $choices, array_merge($input, [
                            'class' => 'form-select', 'prompt' => $required ? 'Pilih ' . $label : '—',
                            'options' => $optionAttributes[$field] ?? [],
                        ])) ?>
                    <?php elseif ($fullWidth): ?>
                        <?= Html::textarea($field, $value, $input + ['rows' => 3]) ?>
                    <?php else: ?>
                        <?= Html::input($field === 'tanggal_lahir' ? 'date' : 'text', $field, $value, $input) ?>
                    <?php endif ?>
                    <?php if ($field === 'is_ready_taaruf'): ?>
                        <div class="form-hint">Jamaah mengelola persetujuan pencantuman sendiri melalui Privasi Saya.</div>
                    <?php endif ?>
                    <?php if (($entity === 'desa' || $posDaerah) && $field === 'daerah_id' && !$choices): ?>
                        <div class="form-hint"><?= Html::a('Tambah Daerah terlebih dahulu', ['admin/form', 'entity' => 'daerah']) ?></div>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            <?php if ($entity === 'jamaah'): ?>
                <div class="col-sm-6">
                    <?= Html::label('Kata sandi', 'password', ['class' => 'form-label' . ($model->isNewRecord ? ' required' : '')]) ?>
                    <?= Html::passwordInput('password', '', [
                        'id' => 'password', 'class' => 'form-control', 'required' => $model->isNewRecord,
                        'minlength' => 12, 'maxlength' => 72, 'autocomplete' => 'new-password',
                    ]) ?>
                    <div class="form-hint"><?= $model->isNewRecord ? 'Masukkan minimal 12 karakter.' : 'Isi untuk mengganti kata sandi.' ?></div>
                </div>
            <?php endif ?>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali ke Daftar', $listRoute, ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>

<?php if ($entity === 'jamaah' && !$model->isNewRecord): ?>
    <div class="card admin-form">
        <div class="card-header"><h3 class="card-title">Mutasi Status Jamaah</h3></div>
        <?= Html::beginForm(['admin/mutasi', 'id' => $model->id], 'post') ?>
        <div class="card-body row g-3">
            <div class="col-sm-6">
                <?= Html::label('Status jamaah', 'status_baru', ['class' => 'form-label']) ?>
                <?= Html::dropDownList('status_baru', $model->status_jamaah,
                    array_combine(AdminMaster::JAMAAH_STATUSES, AdminMaster::JAMAAH_STATUSES),
                    ['class' => 'form-select', 'id' => 'status_baru']) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Alasan mutasi', 'alasan_mutasi', ['class' => 'form-label']) ?>
                <?= Html::textarea('alasan_mutasi', '', ['id' => 'alasan_mutasi', 'class' => 'form-control', 'rows' => 2]) ?>
            </div>
        </div>
        <div class="card-footer"><?= Html::submitButton('Simpan Status', ['class' => 'btn btn-outline-primary']) ?></div>
        <?= Html::endForm() ?>
    </div>
<?php endif ?>
