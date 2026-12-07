<?php

use yii\helpers\Html;

$closing = $book->isNewRecord ? 'Tambah' : 'Ubah';
$title = $book->jenis === 'tilawati' ? 'Jilid' : 'Kitab';
$prefix = 'mengaji-buku-' . ($book->id ?? 'baru');
?>
<details class="card-footer" <?= $open ? 'open' : '' ?>>
    <summary class="fw-semibold"><?= $closing ?> <?= $title ?></summary>
    <?= Html::beginForm(['kurikulum/buku'], 'post', ['class' => 'row g-2 mt-1']) ?>
    <?= Html::hiddenInput('jenis', $book->jenis) ?>
    <?= Html::hiddenInput('id', $book->id ?? '') ?>
    <div class="col-12">
        <?= Html::label($book->labelJudul(), $prefix . '-judul', ['class' => 'form-label required']) ?>
        <?= Html::textInput('judul', $book->judul, [
            'id' => $prefix . '-judul', 'class' => 'form-control', 'required' => true, 'maxlength' => 150,
            'placeholder' => $book->jenis === 'tilawati' ? 'PAUD atau 1' : null,
        ]) ?>
    </div>
    <div class="col-12">
        <?= Html::label('Edisi atau penerbit (opsional)', $prefix . '-edisi', ['class' => 'form-label']) ?>
        <?= Html::textInput('edisi', $book->edisi, ['id' => $prefix . '-edisi', 'class' => 'form-control', 'maxlength' => 100]) ?>
    </div>
    <div class="col-12">
        <?= Html::label('Jumlah Halaman', $prefix . '-jumlah', ['class' => 'form-label required']) ?>
        <?= Html::input('number', 'jumlah_halaman', $book->jumlah_halaman, [
            'id' => $prefix . '-jumlah', 'class' => 'form-control', 'min' => 1, 'max' => 65535, 'required' => true,
        ]) ?>
    </div>
    <div class="col-12"><?= Html::submitButton('Simpan', ['class' => 'btn btn-primary btn-sm']) ?></div>
    <?= Html::endForm() ?>
</details>
