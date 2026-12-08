<?php

use yii\helpers\Html;

$this->title = $person->nama_lengkap;
$group = $person->kelompok;
$territory = [$group?->nama_kelompok, $group?->desa?->nama_desa, $group?->desa?->daerah?->nama_daerah];
$values = $person->getAttributes();
$values['keluarga_id'] = $person->keluarga?->no_kk;
$values['jenis_kelamin'] = ['L' => 'Laki-laki', 'P' => 'Perempuan'][$person->jenis_kelamin] ?? null;
?>
<div class="card">
    <div class="card-header"><h2 class="card-title"><?= Html::encode(implode(' · ', array_filter($territory))) ?></h2></div>
    <div class="card-body">
        <dl class="row mb-0">
            <?php foreach ($fields + ['status_jamaah' => 'Status jamaah'] as $field => $label): ?>
                <dt class="col-sm-4"><?= Html::encode($label) ?></dt>
                <dd class="col-sm-8"><?= Html::encode($values[$field] ?? '—') ?></dd>
            <?php endforeach ?>
        </dl>
    </div>
    <div class="card-footer d-flex gap-2">
        <?php if ($canEdit): ?>
            <?= Html::a('Edit Jamaah', ['jamaah/form', 'id' => $person->id], ['class' => 'btn btn-primary']) ?>
        <?php endif ?>
        <?= Html::a('Kembali', ['jamaah/index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
</div>
