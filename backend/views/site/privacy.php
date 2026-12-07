<?php

use common\services\FotoJamaahService;
use yii\helpers\Html;

$this->title = 'Privasi Saya';
$hasPhoto = FotoJamaahService::hasCurrent($account);
?>
<div class="card mb-3">
    <div class="card-header"><h2 class="card-title">Unggah Foto Profil</h2></div>
    <?= Html::beginForm(['site/unggah-foto'], 'post', ['enctype' => 'multipart/form-data']) ?>
    <div class="card-body">
        <?= Html::label('Pilih foto', 'foto_profil', ['class' => 'form-label required']) ?>
        <?= Html::hiddenInput('MAX_FILE_SIZE', FotoJamaahService::MAX_UPLOAD_BYTES) ?>
        <?= Html::fileInput('foto_profil', null, [
            'id' => 'foto_profil', 'class' => 'form-control', 'accept' => 'image/jpeg,image/png',
            'aria-describedby' => 'foto-profil-hint', 'required' => true,
        ]) ?>
        <div class="form-hint" id="foto-profil-hint">JPG atau PNG, maksimal <?= FotoJamaahService::MAX_UPLOAD_MB ?> MB. Foto lama tersimpan di riwayat.</div>
    </div>
    <div class="card-footer"><?= Html::submitButton('Unggah Foto', ['class' => 'btn btn-primary']) ?></div>
    <?= Html::endForm() ?>
</div>
<?= $this->render('/shared/_foto-jamaah', compact('account')) ?>
<div class="card">
    <div class="card-header"><h2 class="card-title">Persetujuan Ta’aruf</h2></div>
    <?= Html::beginForm(['site/taaruf-consent'], 'post') ?>
    <div class="card-body">
        <p>Jamaah dewasa yang memberi persetujuan dan memenuhi syarat tampil sebagai kandidat. Petugas Ta’aruf yang berwenang dapat melihat foto profil aktif selama Anda terdaftar sebagai kandidat.</p>
        <p>Status persetujuan
            <strong><?= $account->taaruf_consent_at ? 'Disetujui pada ' . Html::encode($account->taaruf_consent_at) : 'Belum menyetujui' ?></strong>
        </p>
        <?php if (!$hasPhoto): ?>
            <div class="alert alert-info mb-0">Unggah foto profil untuk mengikuti Ta’aruf.</div>
        <?php else: ?>
            <section aria-labelledby="taaruf-kriteria" class="mt-3">
                <h3 class="h4" id="taaruf-kriteria">Kriteria Pribadi Calon</h3>
                <?php if ($account->taaruf_consent_at && $criteria->isNewRecord): ?>
                    <p class="text-secondary">Lengkapi kriteria agar Anda dapat tampil sebagai calon.</p>
                <?php endif ?>
                <?= Html::errorSummary($criteria, ['class' => 'alert alert-danger', 'header' => false]) ?>
                <div class="row g-3">
                    <?php foreach ([
                        'min_usia' => ['min' => 18],
                        'max_usia' => ['min' => 18],
                        'min_presensi_pct' => ['min' => 0, 'max' => 100, 'step' => .01],
                        'min_materi_pct' => ['min' => 0, 'max' => 100, 'step' => .01],
                    ] as $field => $limits): ?>
                        <div class="col-sm-6">
                            <?= Html::activeLabel($criteria, $field, ['class' => 'form-label required']) ?>
                            <?= Html::activeInput('number', $criteria, $field, $limits + ['class' => 'form-control', 'required' => true]) ?>
                        </div>
                    <?php endforeach ?>
                    <div class="col-12">
                        <?= Html::activeLabel($criteria, 'catatan_kriteria', ['class' => 'form-label', 'label' => 'Catatan kriteria (opsional)']) ?>
                        <?= Html::activeTextarea($criteria, 'catatan_kriteria', ['class' => 'form-control', 'rows' => 2]) ?>
                    </div>
                </div>
            </section>
        <?php endif ?>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <?= Html::submitButton($account->taaruf_consent_at ? 'Simpan Kriteria' : 'Saya Setuju Ditampilkan', [
            'class' => 'btn btn-primary', 'name' => 'consent', 'value' => '1', 'disabled' => !$hasPhoto,
        ]) ?>
    </div>
    <?= Html::endForm() ?>
    <?php if ($account->taaruf_consent_at): ?>
        <?= Html::beginForm(['site/taaruf-consent'], 'post', ['class' => 'card-footer']) ?>
        <?= Html::submitButton('Cabut Persetujuan', ['class' => 'btn btn-outline-danger', 'name' => 'consent', 'value' => '0']) ?>
        <?= Html::endForm() ?>
    <?php endif ?>
</div>
