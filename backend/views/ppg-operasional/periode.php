<?php

use yii\helpers\Html;

$this->title = 'Periode PPG';
?>
<div class="card">
    <div class="card-header justify-content-between">
        <h2 class="card-title">Tahun Ajaran dan Semester</h2>
        <?= Html::a('Tambah Periode', ['ppg-operasional/periode-form'], ['class' => 'btn btn-primary']) ?>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Periode</th><th>Versi kurikulum</th><th>Rentang KBM</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($periods as $period): ?>
                <tr>
                    <td><?= Html::encode($period->label) ?></td>
                    <td><?= Html::encode($versions[$period->kurikulum_id] ?? '—') ?></td>
                    <td><?= Html::encode(Yii::$app->formatter->asDate($period->mulai) . ' – ' . Yii::$app->formatter->asDate($period->selesai)) ?></td>
                    <td><?= $period->is_active ? 'Aktif' : 'Nonaktif' ?></td>
                    <td class="text-nowrap">
                        <?= Html::a('Buka', ['ppg-operasional/periode-form', 'id' => $period->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                        <?php if (!$period->is_active): ?>
                            <?= Html::a('Aktifkan', ['ppg-operasional/aktifkan-periode', 'id' => $period->id], [
                                'class' => 'btn btn-sm btn-primary',
                                'data' => ['method' => 'post', 'confirm' => 'Aktifkan periode ini? Penulisan data pada periode aktif sebelumnya akan ditutup.'],
                            ]) ?>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$periods): ?><tr><td colspan="5" class="text-secondary">Belum ada periode PPG.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<p class="mt-3"><?= Html::a('Kembali ke Daftar Kelas', ['ppg-operasional/index'], ['class' => 'btn btn-outline-secondary']) ?></p>
