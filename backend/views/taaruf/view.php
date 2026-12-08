<?php

use common\models\ProsesTaaruf;
use yii\helpers\Html;

$this->title = 'Detail Proses Ta’aruf';
$labels = ProsesTaaruf::STATUS_LABELS;
$actions = ProsesTaaruf::TRANSITIONS[$model->status_proses] ?? [];
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Timeline', ['taaruf/index', 'tab' => 'timeline'], ['class' => 'btn btn-outline-secondary']) ?>
    <?php if ($model->status_proses === 'BATAL'): ?>
        <?= Html::a('Buat Rekomendasi Baru', ['taaruf/index'], ['class' => 'btn btn-outline-primary']) ?>
    <?php endif ?>
</div>
<div class="row row-cards">
    <section class="col-lg-6">
        <div class="card">
            <div class="card-header"><h2 class="card-title"><?= Html::encode(($model->priaJamaah?->nama_lengkap ?? '—') . ' / ' . ($model->wanitaJamaah?->nama_lengkap ?? '—')) ?></h2></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= Html::encode($labels[$model->status_proses] ?? $model->status_proses) ?></dd>
                    <dt class="col-sm-4">Mulai</dt><dd class="col-sm-8"><?= Html::encode($model->tanggal_mulai ?? '—') ?></dd>
                    <?php if ($model->tanggal_akad): ?>
                        <dt class="col-sm-4">Tanggal akad</dt><dd class="col-sm-8"><?= Html::encode($model->tanggal_akad) ?></dd>
                        <dt class="col-sm-4">Kartu keluarga</dt><dd class="col-sm-8"><?= $model->isWaitingForKk() ? 'Menunggu KK baru' : 'KK bersama tercatat' ?></dd>
                    <?php elseif ($model->tanggal_selesai): ?>
                        <dt class="col-sm-4"><?= $model->status_proses === 'DISETUJUI' ? 'Tanggal persetujuan' : 'Tanggal selesai' ?></dt>
                        <dd class="col-sm-8"><?= Html::encode($model->tanggal_selesai) ?></dd>
                    <?php endif ?>
                    <?php if ($model->pihak_pengambil_keputusan || $model->alasan_keputusan): ?>
                        <dt class="col-sm-4"><?= $model->status_proses === 'BATAL' ? 'Dibatalkan oleh' : 'Pihak keputusan' ?></dt>
                        <dd class="col-sm-8"><?= Html::encode(ProsesTaaruf::DECIDERS[$model->pihak_pengambil_keputusan] ?? '—') ?></dd>
                        <dt class="col-sm-4">Alasan keputusan</dt><dd class="col-sm-8"><?= nl2br(Html::encode($model->alasan_keputusan ?? '—')) ?></dd>
                    <?php endif ?>
                    <?php if ($model->catatan_pembina): ?>
                        <dt class="col-sm-4">Catatan pembina</dt><dd class="col-sm-8"><?= nl2br(Html::encode($model->catatan_pembina)) ?></dd>
                    <?php endif ?>
                </dl>
                <?php if ($model->isWaitingForKk()): ?>
                    <p class="text-secondary mb-0 mt-3">Setelah nomor KK bersama tersedia, petugas pendataan dapat memperbarui keluarga kedua jamaah melalui Master Keluarga dan Master Jamaah.</p>
                <?php endif ?>
            </div>
        </div>
        <?php if ($actions): ?>
            <div class="card mt-3">
                <div class="card-header"><h2 class="card-title"><?= $model->status_proses === 'PROSES_TAARUF' ? 'Catat Keputusan' : 'Kelola Tahap' ?></h2></div>
                <?php foreach ($actions as $status => $action):
                    $isDecision = in_array($status, ['DISETUJUI', 'BATAL'], true);
                    ?>
                    <details class="card-body border-bottom">
                        <summary class="fw-semibold"><?= Html::encode($action) ?></summary>
                        <?= Html::beginForm(['taaruf/status', 'id' => $model->id], 'post', ['class' => 'mt-3']) ?>
                        <?= Html::hiddenInput('status_awal', $model->status_proses) ?>
                        <?= Html::hiddenInput('status_proses', $status) ?>
                        <?php if ($isDecision): ?>
                            <?= Html::label($status === 'BATAL' ? 'Dibatalkan oleh' : 'Pihak pengambil keputusan', "keputusan-$status", ['class' => 'form-label required']) ?>
                            <?= Html::dropDownList('pihak_pengambil_keputusan', null, ProsesTaaruf::DECIDERS, [
                                'id' => "keputusan-$status", 'class' => 'form-select mb-3', 'prompt' => 'Pilih', 'required' => true,
                            ]) ?>
                            <?= Html::label('Alasan keputusan', "alasan-$status", ['class' => 'form-label required']) ?>
                            <?= Html::textarea('alasan_keputusan', '', ['id' => "alasan-$status", 'class' => 'form-control mb-3', 'rows' => 2, 'required' => true]) ?>
                        <?php elseif ($status === 'MENIKAH'): ?>
                            <?= Html::label('Tanggal akad', 'tanggal_akad', ['class' => 'form-label required']) ?>
                            <?= Html::input('date', 'tanggal_akad', null, [
                                'id' => 'tanggal_akad', 'class' => 'form-control mb-3', 'required' => true,
                                'min' => $model->tanggal_mulai, 'max' => date('Y-m-d'),
                            ]) ?>
                        <?php endif ?>
                        <?= Html::label('Catatan pembina (opsional)', "catatan-$status", ['class' => 'form-label']) ?>
                        <?= Html::textarea('catatan_pembina', '', ['id' => "catatan-$status", 'class' => 'form-control mb-3', 'rows' => 2]) ?>
                        <?= Html::submitButton(Html::encode($action), ['class' => $status === 'BATAL' ? 'btn btn-outline-danger' : 'btn btn-primary']) ?>
                        <?= Html::endForm() ?>
                    </details>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
    <section class="col-lg-6">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Riwayat Tahap</h2></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($history as $event): ?>
                    <li class="list-group-item">
                        <strong><?= Html::encode(isset($labels[$event['status_dari']])
                            ? $labels[$event['status_dari']] . ' → ' . $labels[$event['status_ke']] : $labels[$event['status_ke']]) ?></strong>
                        <div class="text-secondary"><?= Html::encode(Yii::$app->formatter->asDatetime($event['dicatat_at'], 'php:d/m/Y H:i')) ?>
                            · <?= Html::encode($event['aktor'] ?? '—') ?></div>
                        <?php if ($event['catatan']): ?><div><?= nl2br(Html::encode($event['catatan'])) ?></div><?php endif ?>
                        <?php if ($event['pihak_pengambil_keputusan']): ?>
                            <div><?= $event['status_ke'] === 'BATAL' ? 'Dibatalkan oleh' : 'Pihak keputusan' ?>
                                <?= Html::encode(ProsesTaaruf::DECIDERS[$event['pihak_pengambil_keputusan']] ?? '—') ?></div>
                        <?php endif ?>
                        <?php if ($event['alasan_keputusan']): ?><div><?= nl2br(Html::encode($event['alasan_keputusan'])) ?></div><?php endif ?>
                    </li>
                <?php endforeach ?>
                <?php if (!$history): ?><li class="list-group-item text-secondary">Proses ini tercatat sebelum riwayat tahap tersedia.</li><?php endif ?>
            </ul>
        </div>
    </section>
</div>
