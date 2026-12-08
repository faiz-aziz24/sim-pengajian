<?php

use common\models\ProsesTaaruf;
use yii\helpers\Html;
use yii\widgets\LinkPager;

$this->title = 'Riwayat Ta’aruf Calon';
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Daftar Calon', ['taaruf/index'], ['class' => 'btn btn-outline-secondary']) ?>
    <?= Html::a('Detail Calon', ['taaruf/candidate-detail', 'id' => $person->id], ['class' => 'btn btn-outline-primary']) ?>
</div>
<section class="card">
    <div class="card-header"><h2 class="card-title"><?= Html::encode($person->nama_lengkap) ?></h2></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Pasangan</th><th>Tanggal mulai</th><th>Tahap</th><th>Pembatalan</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($cases as $case):
                    $partner = (string) $case->pria_jamaah_id === (string) $person->id ? $case->wanitaJamaah : $case->priaJamaah;
                    $cancellation = $cancellations[$case->id] ?? [];
                    $previous = ProsesTaaruf::STATUS_LABELS[$cancellation['status_dari'] ?? ''] ?? null;
                    ?>
                    <tr>
                        <td><?= Html::encode($partner?->nama_lengkap ?? '—') ?></td>
                        <td><?= Html::encode($case->tanggal_mulai ?? '—') ?></td>
                        <td>
                            <?= Html::encode(ProsesTaaruf::STATUS_LABELS[$case->status_proses] ?? $case->status_proses) ?>
                            <?php if ($previous): ?><div class="text-secondary small">Tahap terakhir <?= Html::encode($previous) ?></div><?php endif ?>
                        </td>
                        <td>
                            <?php if ($case->status_proses === 'BATAL'): ?>
                                <div>Dibatalkan oleh <?= Html::encode(ProsesTaaruf::DECIDERS[$case->pihak_pengambil_keputusan] ?? '—') ?></div>
                                <?php if ($case->tanggal_selesai): ?><div class="text-secondary small"><?= Html::encode($case->tanggal_selesai) ?></div><?php endif ?>
                                <?php if (!empty($cancellation['aktor'])): ?><div class="text-secondary small">Dicatat oleh <?= Html::encode($cancellation['aktor']) ?></div><?php endif ?>
                                <div><?= nl2br(Html::encode($case->alasan_keputusan ?? 'Alasan belum tercatat.')) ?></div>
                            <?php else: ?>—<?php endif ?>
                        </td>
                        <td><?= Html::a('Lihat Proses', ['taaruf/view', 'id' => $case->id], ['class' => 'btn btn-sm btn-outline-primary']) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if (!$cases): ?><tr><td colspan="5" class="text-secondary">Belum ada riwayat Ta’aruf.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination->getPageCount() > 1): ?>
        <div class="card-footer">
            <?= LinkPager::widget([
                'pagination' => $pagination, 'options' => ['class' => 'pagination mb-0'],
                'linkContainerOptions' => ['class' => 'page-item'], 'linkOptions' => ['class' => 'page-link'],
            ]) ?>
        </div>
    <?php endif ?>
</section>
