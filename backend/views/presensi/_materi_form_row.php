<?php

use common\models\JadwalMateri;
use yii\helpers\Html;

$prefix = 'materi[' . $index . ']';
$type = $row['jenis'] ?? 'CERAMAH';
$quran = $type === 'ALQURAN';
?>
<fieldset class="border rounded p-3 mb-3" data-material-row>
    <legend class="float-none w-auto px-1 fs-4 fw-semibold" data-material-number>Materi</legend>
    <?= Html::hiddenInput($prefix . '[id]', $row['id'] ?? '', ['data-material-field' => 'id']) ?>
    <div class="row g-3">
        <div class="col-sm-6">
            <?= Html::label('Jenis materi', 'materi-' . $index . '-jenis', ['class' => 'form-label', 'data-material-label' => 'jenis']) ?>
            <?= Html::dropDownList($prefix . '[jenis]', $type, JadwalMateri::JENIS, [
                'id' => 'materi-' . $index . '-jenis', 'class' => 'form-select', 'data-material-field' => 'jenis',
            ]) ?>
        </div>
        <div class="col-sm-6">
            <?= Html::label('Pemateri', 'materi-' . $index . '-pemateri_id', ['class' => 'form-label', 'data-material-label' => 'pemateri_id']) ?>
            <?= Html::dropDownList($prefix . '[pemateri_id]', $row['pemateri_id'] ?? '', $speakers, [
                'id' => 'materi-' . $index . '-pemateri_id', 'class' => 'form-select', 'prompt' => 'Pilih pemateri (opsional)',
                'data-material-field' => 'pemateri_id',
            ]) ?>
        </div>
        <?php foreach (['surat' => ['Nama surah', 120], 'ayat' => ['Nomor ayat', 100]] as $field => [$label, $length]): ?>
            <div class="col-sm-6" data-quran-field <?= $quran ? '' : 'hidden' ?>>
                <?= Html::label($label, 'materi-' . $index . '-' . $field, ['class' => 'form-label', 'data-material-label' => $field]) ?>
                <?= Html::textInput($prefix . '[' . $field . ']', $row[$field] ?? '', [
                    'id' => 'materi-' . $index . '-' . $field, 'class' => 'form-control', 'maxlength' => $length,
                    'data-material-field' => $field, 'disabled' => !$quran,
                ]) ?>
            </div>
        <?php endforeach ?>
        <div class="col-12">
            <?= Html::label('Judul atau isi materi', 'materi-' . $index . '-judul', ['class' => 'form-label', 'data-material-label' => 'judul']) ?>
            <?= Html::textarea($prefix . '[judul]', $row['judul'] ?? '', [
                'id' => 'materi-' . $index . '-judul', 'class' => 'form-control', 'rows' => 2, 'data-material-field' => 'judul',
            ]) ?>
        </div>
        <div class="col-12">
            <button type="button" class="btn btn-sm btn-outline-danger" data-remove-material>Hapus Materi</button>
        </div>
    </div>
</fieldset>
