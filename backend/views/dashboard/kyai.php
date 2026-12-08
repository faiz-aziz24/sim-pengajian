<?php

use yii\helpers\Html;

$this->title = 'Dashboard Kyai';
?>
<p class="text-secondary"><?= Html::encode($scope) ?></p>
<div class="row row-cards mb-3">
    <?php foreach ($metrics as $label => $count): ?>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-secondary"><?= Html::encode($label) ?></div>
                    <div class="h2 mt-1 mb-0"><?= number_format($count, 0, ',', '.') ?></div>
                    <?php if ($label === 'Transaksi infaq bulan ini'): ?>
                        <small class="text-secondary"><?= Html::encode($monthlyPeriod) ?></small>
                    <?php endif ?>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
<div class="row row-cards">
    <?php foreach (['Jadwal Pengajian' => $schedules, 'Undangan Musyawarah Saya' => $meetings] as $title => $events): ?>
        <section class="col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title"><?= Html::encode($title) ?></h2></div>
                <?php if ($events): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($events as $event): ?>
                            <li class="list-group-item">
                                <strong><?= Html::encode($event->judul_kegiatan ?? $event->judul_musyawarah) ?></strong>
                                <div class="text-secondary">
                                    <?= Html::encode(Yii::$app->formatter->asDatetime($event->waktu_mulai, 'php:d/m/Y H:i')) ?>
                                    · <?= Html::encode($event->lokasi_tempat ?? $event->lokasiMasjid?->nama_masjid ?? '—') ?>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php else: ?>
                    <div class="card-body text-secondary">Belum ada agenda mendatang.</div>
                <?php endif ?>
            </div>
        </section>
    <?php endforeach ?>
</div>
