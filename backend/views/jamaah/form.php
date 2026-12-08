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
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali', $id === null ? ['jamaah/index'] : ['jamaah/view', 'id' => $id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
