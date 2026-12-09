<?php

use yii\helpers\Html;

?>
<div class="d-flex gap-2">
    <?= Html::a('Detail', ['sekretaris/view', 'id' => $id] + $params, ['class' => 'btn btn-sm btn-outline-primary']) ?>
    <?php if ($canScan): ?>
        <?= Html::a('Presensi', ['sekretaris/scan', 'id' => $id] + $params, ['class' => 'btn btn-sm btn-outline-primary']) ?>
    <?php endif ?>
    <?php if ($editable): ?>
        <?= Html::a('Edit', ['sekretaris/update', 'id' => $id] + $params, ['class' => 'btn btn-sm btn-outline-secondary']) ?>
    <?php endif ?>
</div>
