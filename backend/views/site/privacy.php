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
        <?= Html::fileInput('foto_profil', null, [
            'id' => 'foto_profil', 'class' => 'form-control', 'accept' => 'image/jpeg,image/png', 'required' => true,
        ]) ?>
        <div class="form-hint">JPG atau PNG, maksimal 5 MB. Foto lama tersimpan di riwayat.</div>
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
        <?php endif ?>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <?= Html::submitButton('Saya Setuju Ditampilkan', ['class' => 'btn btn-primary', 'name' => 'consent', 'value' => '1', 'disabled' => !$hasPhoto]) ?>
        <?php if ($account->taaruf_consent_at): ?>
            <?= Html::submitButton('Cabut Persetujuan', ['class' => 'btn btn-outline-danger', 'name' => 'consent', 'value' => '0']) ?>
        <?php endif ?>
    </div>
    <?= Html::endForm() ?>
</div>
