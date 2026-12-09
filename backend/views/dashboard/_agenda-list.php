<?php

use common\models\JadwalPengajian;
use yii\helpers\Html;

$formatter = Yii::$app->formatter;
?>
<section class="card h-100">
    <div class="card-header"><h3 class="card-title"><?= Html::encode($title) ?></h3></div>
    <?php if ($events): ?>
        <ul class="list-group list-group-flush">
            <?php foreach ($events as $event): ?>
                <?php
                $isSchedule = $event instanceof JadwalPengajian;
                $name = $isSchedule ? $event->judul_kegiatan : $event->judul_musyawarah;
                if ($isSchedule && ($showScheduleType ?? false)) {
                    $type = $event->jenis_agenda === 'GENERUS' ? 'Pengajian Muda-Mudi' : 'Pengajian Umum';
                    $name = $type . ' - ' . $name;
                }
                $location = $isSchedule ? $event->lokasiMasjid?->nama_masjid : $event->lokasi_tempat;
                $start = $event->waktu_mulai;
                $end = $event->waktu_selesai;
                $startLabel = $formatter->asDatetime($start, 'd MMMM yyyy, HH:mm');
                $endLabel = substr($start, 0, 10) === substr($end, 0, 10)
                    ? $formatter->asTime($end, 'HH:mm') : $formatter->asDatetime($end, 'd MMMM yyyy, HH:mm');
                ?>
                <li class="list-group-item">
                    <strong><?= Html::encode($name) ?></strong>
                    <div class="text-secondary"><?= Html::encode($startLabel . ' – ' . $endLabel) ?></div>
                    <?php if ($location): ?>
                        <div class="text-secondary"><?= Html::encode($location) ?></div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <p class="card-body text-secondary mb-0">Belum ada agenda mendatang bulan ini.</p>
    <?php endif ?>
</section>
