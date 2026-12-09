<?php

use yii\helpers\Html;

$this->title = 'Dashboard';
?>
<?= $this->render('_agenda', $agenda) ?>
<?php if ($metrics): ?>
    <div class="row row-cards">
        <?php foreach ($metrics as $title => $value): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-stat">
                    <div class="card-body">
                        <div class="subheader"><?= Html::encode($title) ?></div>
                        <div class="h1 mb-2"><?= number_format($value, 0, ',', '.') ?></div>
                        <div class="text-secondary small">Sesuai cakupan peran aktif</div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
