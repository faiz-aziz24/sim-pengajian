<?php

use common\services\{PpgQuran, PpgRincianTarget};
use yii\helpers\Html;

$prefix = 'rincian[' . $index . ']';
$storedKind = $row['jenis'] ?? '';
$kind = in_array($storedKind, ['JUZ', 'SURAT'], true) ? 'AL_QURAN' : $storedKind;
$mode = $row['bentuk_quran'] ?? ($kind === 'AL_QURAN' ? $storedKind : '');
$row['bentuk_quran'] = $mode;
$isQuran = $kind === 'AL_QURAN';
$isTilawaty = $kind === 'TILAWATY';
$isHadis = in_array($kind, ['KUMPULAN_HADIS', 'KUTUBUS_SITTAH'], true);
$isJuz = $isQuran && $mode === 'JUZ';
$isSurat = $isQuran && $mode === 'SURAT';
$legacySurat = $isSurat && (int) ($row['nomor_sampai'] ?? 0) > (int) ($row['nomor_mulai'] ?? 0);
$surat = PpgQuran::suratOptions();
$active = [
    'quran' => $isQuran, 'juz' => $isJuz, 'surat' => $isSurat,
    'tilawaty' => $isTilawaty, 'hadis' => $isHadis, 'halaman' => $isTilawaty || $isHadis,
];

$control = static function (string $section, string $field, string $label, ?array $choices = null, array $options = [])
    use ($prefix, $index, $row, $active): string {
    $id = "rincian-$section-$field-$index";
    $name = $prefix . '[' . $field . ']';
    $value = $active[$section] ? ($row[$field] ?? '') : '';
    $labelTag = Html::label($label, $id, ['class' => 'form-label']);
    $options += ['id' => $id, 'required' => true];
    if ($choices !== null) {
        return $labelTag . Html::dropDownList($name, $value, $choices,
            $options + ['class' => 'form-select', 'prompt' => 'Pilih']);
    }
    return $labelTag . Html::input($options['type'] ?? 'number', $name, $value,
        $options + ['class' => 'form-control', 'min' => 1]);
};

$group = static fn (string $panel, bool $visible): array => [
    'class' => 'col-12', 'data-ppg-panel' => $panel, 'hidden' => !$visible, 'disabled' => !$visible || !$editable,
];
?>
<div class="row g-3 border-bottom pb-3 mb-3" data-ppg-detail>
    <div class="col-sm-5">
        <?= Html::label('Jenis', "rincian-jenis-$index", ['class' => 'form-label']) ?>
        <?= Html::dropDownList($prefix . '[jenis]', $kind, PpgRincianTarget::JENIS, [
            'id' => "rincian-jenis-$index", 'class' => 'form-select', 'disabled' => !$editable, 'required' => true,
            'prompt' => 'Pilih jenis rincian', 'data-ppg-kind' => true,
        ]) ?>
    </div>
    <?php if ($editable): ?>
        <div class="col-sm d-flex align-items-end justify-content-sm-end">
            <?= Html::button('Hapus', ['class' => 'btn btn-outline-danger', 'data-ppg-remove' => true, 'aria-label' => 'Hapus rincian']) ?>
        </div>
    <?php endif ?>
    <?= Html::beginTag('fieldset', $group('quran', $isQuran)) ?>
        <div class="row g-3">
            <div class="col-sm-5">
                <?= $control('quran', 'bentuk_quran', 'Target berdasarkan', ['JUZ' => 'Juz', 'SURAT' => 'Surat'],
                    ['data-ppg-mode' => true]) ?>
            </div>
        </div>
    <?= Html::endTag('fieldset') ?>
    <?= Html::beginTag('fieldset', $group('juz', $isJuz)) ?>
        <div class="row g-3">
            <?php foreach (['mulai' => 'Awal', 'sampai' => 'Akhir'] as $side => $label): ?>
                <div class="col-xl-6">
                    <div class="row g-2">
                        <div class="col-3">
                            <?= $control('juz', "nomor_$side", "Juz $label", options: ['max' => 30, 'data-ppg-juz' => $side]) ?>
                        </div>
                        <div class="col-5">
                            <?= $control('juz', "surat_$side", "Surat $label", $surat, ['data-ppg-surat' => $side]) ?>
                        </div>
                        <div class="col-4">
                            <?= $control('juz', "ayat_$side", "Ayat $label", options: ['max' => 286, 'data-ppg-ayat' => $side]) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?= Html::endTag('fieldset') ?>
    <?= Html::beginTag('fieldset', $group('surat', $isSurat) + ['data-ppg-legacy-surat' => $legacySurat ? '1' : null]) ?>
        <div class="row g-3">
            <div class="col-sm-6">
                <?= $control('surat', 'nomor_mulai', $legacySurat ? 'Surat Awal' : 'Surat', $surat,
                    ['data-ppg-surat' => 'mulai', 'disabled' => $legacySurat]) ?>
                <?php if ($legacySurat): ?>
                    <?= Html::hiddenInput($prefix . '[nomor_mulai]', $row['nomor_mulai']) ?>
                <?php endif ?>
            </div>
            <?php if ($legacySurat): ?>
                <div class="col-sm-6">
                    <?= $control('surat', 'nomor_sampai', 'Surat Akhir', $surat, ['data-ppg-surat' => 'sampai', 'disabled' => true]) ?>
                    <?= Html::hiddenInput($prefix . '[nomor_sampai]', $row['nomor_sampai']) ?>
                </div>
            <?php endif ?>
            <div class="col-6 col-sm-3">
                <?= $control('surat', 'ayat_mulai', 'Ayat Awal', options: ['max' => 286, 'data-ppg-ayat' => 'mulai']) ?>
            </div>
            <div class="col-6 col-sm-3">
                <?= $control('surat', 'ayat_sampai', 'Ayat Akhir', options: ['max' => 286, 'data-ppg-ayat' => 'sampai']) ?>
            </div>
        </div>
    <?= Html::endTag('fieldset') ?>
    <?= Html::beginTag('fieldset', $group('tilawaty', $isTilawaty)) ?>
        <div class="row g-3">
            <div class="col-sm-6">
                <?= $control('tilawaty', 'jilid', 'Jilid', options: ['type' => 'text', 'maxlength' => 30, 'placeholder' => 'PAUD atau 1']) ?>
            </div>
        </div>
    <?= Html::endTag('fieldset') ?>
    <?= Html::beginTag('fieldset', $group('hadis', $isHadis)) ?>
        <div class="row g-3">
            <div class="col-sm-8">
                <?= $control('hadis', 'nama_kitab', 'Nama Kitab', options: ['type' => 'text', 'maxlength' => 150]) ?>
            </div>
        </div>
    <?= Html::endTag('fieldset') ?>
    <?= Html::beginTag('fieldset', $group('halaman', $isTilawaty || $isHadis)) ?>
        <div class="row g-3">
            <div class="col-6 col-sm-3">
                <?= $control('halaman', 'nomor_mulai', 'Halaman Awal', options: ['max' => 65535]) ?>
            </div>
            <div class="col-6 col-sm-3">
                <?= $control('halaman', 'nomor_sampai', 'Halaman Akhir', options: ['max' => 65535]) ?>
            </div>
        </div>
    <?= Html::endTag('fieldset') ?>
    <?= Html::beginTag('fieldset', $group('keterangan', $kind !== '')) ?>
        <?= Html::label('Keterangan', "rincian-keterangan-$index", ['class' => 'form-label']) ?>
        <?= Html::textarea($prefix . '[keterangan]', $row['keterangan'] ?? '', [
            'id' => "rincian-keterangan-$index", 'class' => 'form-control', 'rows' => 2,
            'maxlength' => 250, 'required' => $kind === 'RINCIAN', 'data-ppg-text' => true,
        ]) ?>
    <?= Html::endTag('fieldset') ?>
</div>
