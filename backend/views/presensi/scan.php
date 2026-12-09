<?php

use common\models\JadwalPengajian;
use yii\helpers\Html;

$this->title = 'Presensi · ' . $schedule->judul_kegiatan;
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Daftar Jadwal', ['presensi/index'], ['class' => 'btn btn-outline-secondary']) ?>
    <div><?= Html::encode(implode(' · ', [JadwalPengajian::AGENDA_TYPES[$schedule->jenis_agenda], ucfirst(strtolower($schedule->tingkat)),
        $schedule->lokasiMasjid?->nama_masjid ?? '—'])) ?></div>
</div>
<?= $this->render('_materi', ['schedule' => $schedule]) ?>
<?= $this->render('_attendance', [
    'agendaId' => $schedule->id, 'records' => $records, 'canMark' => $schedule->status_kegiatan !== 'CANCELLED',
    'mark' => ['presensi/mark', 'id' => $schedule->id],
    'options' => ['presensi/participants', 'id' => $schedule->id],
    'sync' => ['presensi/sync'], 'queueConfig' => [],
]) ?>
