<?php

use yii\helpers\Html;

?>
<div class="d-flex gap-2">
    <?= Html::a('Edit', ['admin/form', 'entity' => $entity, 'id' => $id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
    <?= Html::a('Hapus', ['admin/delete', 'entity' => $entity, 'id' => $id], [
        'class' => 'btn btn-sm btn-outline-danger',
        'data' => ['method' => 'post', 'confirm' => 'Hapus data ini?'],
    ]) ?>
</div>
