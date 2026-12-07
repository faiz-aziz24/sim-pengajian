<?php

use backend\models\AdminMaster;
use backend\assets\TablerAsset;
use common\services\FotoJamaahService;
use yii\helpers\{Html, Url};
use yii\validators\RangeValidator;

$this->title = ($model->isNewRecord ? 'Tambah ' : 'Edit ') . $master['label'];
$route = ['admin/form', 'entity' => $entity];
if (!$model->isNewRecord) {
    $route['id'] = $model->id;
}
$listRoute = ['admin/index', 'entity' => $entity];
$flags = ['is_berpenghasilan', 'is_ready_taaruf', 'is_penceramah_luar', 'is_active'];
$textareas = ['alamat_masjid', 'alamat_domisili', 'catatan', 'deskripsi'];
if ($entity === 'jamaah') {
    $this->registerJsFile(Url::base() . '/js/keluarga-form.js', ['depends' => [TablerAsset::class]]);
}
?>
<div class="card mb-3 admin-form">
    <?= Html::beginForm($route, 'post', $entity === 'jamaah' ? ['enctype' => 'multipart/form-data', 'id' => 'jamaah-form'] : []) ?>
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
                if ($entity === 'keluarga' && $model->isNewRecord && $field === 'kepala_keluarga_id') {
                    continue;
                }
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
                        <div class="form-hint">Ta’aruf memerlukan foto profil aktif dan persetujuan jamaah melalui Privasi Saya.</div>
                    <?php endif ?>
                    <?php if ($entity === 'jamaah' && $field === 'keluarga_id'): ?>
                        <?= Html::hiddenInput('keluarga_baru_no_kk', $newFamily?->no_kk) ?>
                        <?= Html::hiddenInput('keluarga_baru_alamat', $newFamily?->alamat_domisili) ?>
                        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                            <?= Html::button('Tambah KK', ['class' => 'btn btn-sm btn-outline-primary', 'data-family-open' => true]) ?>
                            <span data-family-summary role="status"><?= $newFamily?->no_kk ? Html::encode('KK baru · ' . $newFamily->no_kk) : '' ?></span>
                            <?= Html::button('Batal buat KK', ['class' => 'btn btn-sm btn-outline-secondary', 'data-family-clear' => true, 'hidden' => !$newFamily]) ?>
                        </div>
                    <?php endif ?>
                    <?php if ($entity === 'keluarga' && $field === 'kepala_keluarga_id'): ?>
                        <div class="form-hint">Pilih dari anggota KK ini. Jika kepala keluarga diganti, hubungan kepala sebelumnya menjadi Famili Lain.</div>
                    <?php endif ?>
                    <?php if (($entity === 'desa' || $posDaerah) && $field === 'daerah_id' && !$choices): ?>
                        <div class="form-hint"><?= Html::a('Tambah Daerah terlebih dahulu', ['admin/form', 'entity' => 'daerah']) ?></div>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            <?php if ($entity === 'jamaah'): ?>
                <div class="col-sm-6">
                    <?= Html::label('Foto profil', 'foto_profil', ['class' => 'form-label']) ?>
                    <?= Html::hiddenInput('MAX_FILE_SIZE', FotoJamaahService::MAX_UPLOAD_BYTES) ?>
                    <?= Html::fileInput('foto_profil', null, [
                        'id' => 'foto_profil', 'class' => 'form-control', 'accept' => 'image/jpeg,image/png',
                        'aria-describedby' => 'foto-profil-hint',
                    ]) ?>
                    <div class="form-hint" id="foto-profil-hint">JPG atau PNG, maksimal <?= FotoJamaahService::MAX_UPLOAD_MB ?> MB. Foto sebelumnya tersimpan di riwayat.</div>
                </div>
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

<?php if ($entity === 'jamaah'): ?>
    <dialog class="card family-dialog" id="keluarga-dialog" aria-labelledby="keluarga-dialog-title">
        <form method="dialog" id="keluarga-dialog-form">
        <div class="card-header justify-content-between">
            <h2 class="card-title" id="keluarga-dialog-title">Tambah Kartu Keluarga</h2>
            <?= Html::button('', ['class' => 'btn-close', 'aria-label' => 'Tutup', 'data-family-close' => true]) ?>
        </div>
        <div class="card-body">
            <?= Html::label('Nomor kartu keluarga', 'kk_dialog_number', ['class' => 'form-label required']) ?>
            <?= Html::textInput('no_kk', null, ['id' => 'kk_dialog_number', 'class' => 'form-control mb-3', 'required' => true,
                'maxlength' => 20, 'autofocus' => true]) ?>
            <?= Html::label('Alamat domisili', 'kk_dialog_address', ['class' => 'form-label']) ?>
            <?= Html::textarea('alamat', null, ['id' => 'kk_dialog_address', 'class' => 'form-control', 'rows' => 3]) ?>
            <div class="form-hint">KK baru dibuat saat formulir Jamaah disimpan.</div>
        </div>
        <div class="card-footer"><?= Html::submitButton('Gunakan KK Ini', ['class' => 'btn btn-primary']) ?></div>
        </form>
    </dialog>
    <?php if (!$model->isNewRecord): ?>
        <?= $this->render('/shared/_foto-jamaah', ['account' => $model]) ?>
    <?php endif ?>
<?php endif ?>

<?php if ($entity === 'keluarga' && !$model->isNewRecord): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Anggota Keluarga</h2></div>
        <?php if ($members): ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($members as $member): ?>
                    <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span><?= Html::encode($member->nama_lengkap) ?> · <?= Html::encode(ucwords(strtolower(str_replace('_', ' ', $member->hubungan_keluarga)))) ?></span>
                        <?= Html::a('Edit Jamaah', ['admin/form', 'entity' => 'jamaah', 'id' => $member->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php else: ?>
            <p class="card-body mb-0">Belum ada anggota. Pilih KK ini saat menambah atau mengedit jamaah.</p>
        <?php endif ?>
    </div>
<?php endif ?>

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
