<?php

use common\models\PresensiJamaah;
use yii\helpers\Html;

?>
<table class="<?= Html::encode($tableClass) ?>">
    <thead><tr>
        <?php foreach (PresensiJamaah::STATUS_LABELS as $label): ?><th scope="col"><?= Html::encode($label) ?></th><?php endforeach ?>
    </tr></thead>
    <tbody><tr>
        <?php foreach (PresensiJamaah::STATUS_LABELS as $status => $label): ?><td><?= (int) $totals[$status] ?></td><?php endforeach ?>
    </tr></tbody>
</table>
