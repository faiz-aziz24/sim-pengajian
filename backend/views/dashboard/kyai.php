<?php

use yii\helpers\Html;

$this->title = 'Dashboard Kyai';
?>
<p class="text-secondary"><?= Html::encode($scope) ?></p>
<?= $this->render('_agenda', $agenda) ?>
<div class="row row-cards mb-3">
    <?php foreach ($metrics as $label => $count): ?>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-secondary"><?= Html::encode($label) ?></div>
                    <div class="h2 mt-1 mb-0"><?= number_format($count, 0, ',', '.') ?></div>
                    <?php if ($label === 'Transaksi infaq bulan ini'): ?>
                        <small class="text-secondary"><?= Html::encode($agenda['period']) ?></small>
                    <?php endif ?>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
<?= $this->render('_agenda-list', ['title' => 'Jadwal Pengajian Wilayah', 'events' => $schedules, 'showScheduleType' => true]) ?>
