<?php use yii\helpers\Html; ?>

<section class="mb-4">
    <h2 class="h3 mb-3">Agenda Saya · <?= Html::encode($period) ?></h2>
    <div class="row row-cards">
        <div class="col-lg-6">
            <?= $this->render('_agenda-list', ['title' => 'Jadwal Pengajian', 'events' => $schedules]) ?>
        </div>
        <div class="col-lg-6">
            <?= $this->render('_agenda-list', ['title' => 'Undangan Musyawarah', 'events' => $meetings]) ?>
        </div>
    </div>
</section>
