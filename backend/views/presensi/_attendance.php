<?php

use backend\assets\TerritoryFormAsset;
use common\models\PresensiJamaah;
use yii\helpers\{Html, Json, Url};
use yii\web\View;

if ($canMark) {
    TerritoryFormAsset::register($this);
    $this->registerJs(<<<'JS'
const jamaah = document.getElementById('presensi-jamaah');
if (window.jQuery?.fn?.select2) {
    jQuery(jamaah).select2({
        width: '100%',
        placeholder: 'Cari nama jamaah',
        allowClear: true,
        ajax: { url: jamaah.dataset.source, dataType: 'json', delay: 250 },
        language: {
            noResults: () => 'Jamaah yang belum tercatat tidak ditemukan',
            searching: () => 'Mencari jamaah…',
            errorLoading: () => 'Daftar jamaah gagal dimuat',
        },
    });
}
JS);
    $this->registerJs('window.PRESENSI_CFG = ' . Json::htmlEncode([
        'jadwalId' => (string) $agendaId,
        'syncUrl' => Url::to($sync),
        'csrfToken' => Yii::$app->request->getCsrfToken(),
    ] + $queueConfig) . ';', View::POS_HEAD);
    $this->registerJsFile(Url::base() . '/js/presensi-offline.js?v=4', ['depends' => [TerritoryFormAsset::class]]);
}
?>
<?php if (!$canMark): ?>
    <div class="alert alert-warning">Agenda ini dibatalkan.</div>
<?php endif ?>
<div class="row row-cards">
    <?php if ($canMark): ?>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Presensi Manual</h2></div>
                <?= Html::beginForm($mark, 'post', ['id' => 'presensi-manual']) ?>
                <div class="card-body">
                    <div class="mb-3">
                        <?= Html::label('Jamaah', 'presensi-jamaah', ['class' => 'form-label required']) ?>
                        <?= Html::dropDownList('jamaah_id', null, [], [
                            'id' => 'presensi-jamaah', 'class' => 'form-select', 'prompt' => 'Pilih jamaah', 'required' => true,
                            'data-source' => Url::to($options),
                        ]) ?>
                    </div>
                    <div class="mb-3">
                        <?= Html::label('Status', 'presensi-status-manual', ['class' => 'form-label']) ?>
                        <?= Html::dropDownList('status', 'HADIR', PresensiJamaah::STATUS_LABELS, [
                            'id' => 'presensi-status-manual', 'class' => 'form-select',
                        ]) ?>
                    </div>
                    <?= Html::submitButton('Simpan Presensi Manual', ['class' => 'btn btn-primary']) ?>
                </div>
                <?= Html::endForm() ?>
            </div>
            <div class="card mt-3">
                <div class="card-header"><h2 class="card-title">Scan QR · Hadir</h2></div>
                <div class="card-body">
                    <video id="qr-video" class="w-100 rounded" autoplay muted playsinline style="max-height:240px;background:#222"></video>
                    <?= Html::button('Mulai Kamera', ['id' => 'start-camera', 'class' => 'btn btn-outline-primary my-3 w-100']) ?>
                    <?= Html::beginForm($mark, 'post', ['id' => 'presensi-form']) ?>
                    <?= Html::label('Token Kartu QR', 'qr_token', ['class' => 'form-label required']) ?>
                    <?= Html::textInput('qr_token', '', [
                        'id' => 'qr_token', 'class' => 'form-control mb-3', 'autocomplete' => 'off',
                        'spellcheck' => 'false', 'required' => true,
                    ]) ?>
                    <?= Html::submitButton('Catat Hadir', ['class' => 'btn btn-primary']) ?>
                    <?= Html::endForm() ?>
                    <div id="sync-state" role="status" class="alert alert-info mt-3">Memeriksa antrean presensi…</div>
                    <?= Html::button('Sinkronkan Sekarang', ['id' => 'sync-now', 'class' => 'btn btn-outline-secondary']) ?>
                </div>
            </div>
        </div>
    <?php endif ?>
    <div class="<?= $canMark ? 'col-lg-7' : 'col-12' ?>">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Presensi Tersimpan</h2></div>
            <div class="table-responsive">
                <table class="table card-table">
                    <thead><tr><th>Jamaah</th><th>Status</th><th>Waktu</th><th>Offline</th></tr></thead>
                    <tbody>
                        <?php foreach ($records as $record): ?>
                            <tr>
                                <td><?= Html::encode($record->jamaah?->nama_lengkap ?? '—') ?></td>
                                <td><?= Html::encode(PresensiJamaah::STATUS_LABELS[$record->status_kehadiran] ?? $record->status_kehadiran) ?></td>
                                <td><?= Html::encode($record->waktu_presensi ?? '—') ?></td>
                                <td><?= ($record->is_offline_sync ?? $record->offline_event_id !== null) ? 'Ya' : 'Tidak' ?></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (!$records): ?><tr><td colspan="4" class="text-secondary">Belum ada presensi.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
