<?php

use yii\helpers\Html;

?>
<div class="d-flex gap-2">
    <?= Html::a('Scan / Presensi', ['presensi/scan', 'id' => $id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
    <?php if ($editable): ?>
        <?= Html::a('Edit', ['presensi/update', 'id' => $id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
    <?php endif ?>
</div>
