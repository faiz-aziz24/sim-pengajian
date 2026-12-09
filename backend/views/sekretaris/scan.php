<?php

use yii\helpers\Html;

$this->title = 'Presensi Musyawarah Muda-Mudi · ' . $agenda->judul_musyawarah;
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Detail Agenda', ['sekretaris/view', 'id' => $agenda->id] + $params, ['class' => 'btn btn-outline-secondary']) ?>
    <div><?= Html::encode(ucfirst(strtolower($agenda->tingkat_wilayah)) . ' · ' . $agenda->lokasi_tempat) ?></div>
</div>
<?= $this->render('/presensi/_attendance', [
    'agendaId' => $agenda->id, 'records' => $records, 'canMark' => $agenda->status_musyawarah !== 'CANCELLED',
    'mark' => ['sekretaris/mark', 'id' => $agenda->id] + $params,
    'options' => ['sekretaris/attendance-options', 'id' => $agenda->id] + $params,
    'sync' => ['sekretaris/sync'] + $params,
    'queueConfig' => ['queueName' => 'sim-pengajian-musyawarah-' . Yii::$app->user->id],
]) ?>
