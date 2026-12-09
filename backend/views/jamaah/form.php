<?php

use yii\helpers\Html;

$this->title = $id === null ? 'Tambah Jamaah' : 'Edit Jamaah';
$choices = [
    'jenis_kelamin' => ['L' => 'Laki-laki', 'P' => 'Perempuan'],
    'keluarga_id' => $families,
    'hubungan_keluarga' => ['KEPALA_KELUARGA' => 'Kepala Keluarga', 'ISTRI' => 'Istri', 'ANAK' => 'Anak', 'FAMILI_LAIN' => 'Famili Lain'],
    'status_pernikahan' => ['BELUM_MENIKAH' => 'Belum Menikah', 'MENIKAH' => 'Menikah', 'JANDA_DUDA' => 'Janda/Duda'],
];
?>
<div class="card">
    <?= Html::beginForm(['jamaah/form', 'id' => $id], 'post') ?>
    <div class="card-header"><h2 class="card-title"><?= Html::encode($person->kelompok?->nama_kelompok) ?></h2></div>
    <div class="card-body">
        <?= Html::errorSummary($person, ['class' => 'alert alert-danger', 'header' => false]) ?>
        <div class="row g-3">
            <?php foreach ($fields as $field => $label):
                $required = $person->isAttributeRequired($field);
                $options = ['id' => 'jamaah-' . $field, 'required' => $required];
                ?>
                <div class="col-md-6">
                    <?= Html::label($label, $options['id'], ['class' => 'form-label' . ($required ? ' required' : '')]) ?>
                    <?php if (isset($choices[$field])): ?>
                        <?= Html::dropDownList($field, $person->$field, $choices[$field], $options + [
                            'class' => 'form-select', 'prompt' => $required ? 'Pilih' : '—',
                        ]) ?>
                    <?php else: ?>
                        <?= Html::input(match ($field) {
                            'tanggal_lahir' => 'date', 'no_telepon' => 'tel', default => 'text',
                        }, $field, $person->$field, $options + ['class' => 'form-control']) ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
        <?php if ($canCreateLogin): ?>
            <fieldset class="border-top mt-4 pt-3">
                <legend class="fs-4">Akun Login (opsional)</legend>
                <div class="row g-3">
                    <div class="col-md-6">
                        <?= Html::label('Username', 'jamaah-username', ['class' => 'form-label']) ?>
                        <?= Html::textInput('username', $person->username, ['id' => 'jamaah-username', 'class' => 'form-control', 'maxlength' => 50, 'autocomplete' => 'off']) ?>
                    </div>
                    <div class="col-md-6">
                        <?= Html::label('Kata sandi awal', 'jamaah-password', ['class' => 'form-label']) ?>
                        <?= Html::passwordInput('password', null, ['id' => 'jamaah-password', 'class' => 'form-control', 'autocomplete' => 'new-password']) ?>
                        <div class="form-hint">Isi username dan kata sandi awal (12–72 byte) untuk membuat akun.</div>
                    </div>
                </div>
            </fieldset>
        <?php endif ?>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali', $id === null ? ['jamaah/index'] : ['jamaah/view', 'id' => $id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
