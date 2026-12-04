<?php

use common\services\TerritoryDirectory;
use yii\helpers\Html;

$labels = ['DAERAH' => 'Daerah', 'DESA' => 'Desa', 'KELOMPOK' => 'Kelompok'];
$fields = TerritoryDirectory::FIELDS;
$depth = array_search($level, array_keys($fields), true);
$visibleFields = $depth === false ? [] : array_slice($fields, 0, $depth + 1);
?>
<?php foreach ($fields as $level => $field):
    $label = $labels[$level];
    $visible = isset($visibleFields[$level]);
    $attributes = [
        'id' => $field, 'class' => 'form-select', 'prompt' => 'Pilih ' . $label,
        'options' => $territories[$field]['attributes'], 'required' => $visible, 'disabled' => !$visible,
    ];
    if ($level !== 'DAERAH') {
        $attributes += [
            'data-filtered-by' => $level === 'DESA' ? 'daerah_id' : 'desa_id',
            'data-parent-label' => $level === 'DESA' ? 'Daerah' : 'Desa',
            'data-option-label' => $label,
        ];
    }
    ?>
    <div class="col-md-4" data-territory-level="<?= Html::encode($level) ?>" <?= $visible ? '' : 'hidden' ?>>
        <?= Html::label($label, $field, ['class' => 'form-label required']) ?>
        <?= Html::dropDownList($field, $data[$field], $territories[$field]['options'], $attributes) ?>
    </div>
<?php endforeach ?>
