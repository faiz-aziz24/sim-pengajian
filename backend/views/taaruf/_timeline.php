<?php

use common\models\ProsesTaaruf;
use yii\helpers\Html;
use yii\widgets\LinkPager;
?>
<section class="card">
    <div class="card-header"><h2 class="card-title">Daftar Proses</h2></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Pasangan</th><th>Mulai</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($cases as $case): ?>
                    <tr>
                        <td><?= Html::encode(($case->priaJamaah?->nama_lengkap ?? '—') . ' / ' . ($case->wanitaJamaah?->nama_lengkap ?? '—')) ?></td>
                        <td><?= Html::encode($case->tanggal_mulai) ?></td>
                        <td>
                            <?= Html::encode(ProsesTaaruf::STATUS_LABELS[$case->status_proses] ?? $case->status_proses) ?>
                            <?php if ($case->tanggal_akad): ?><div class="text-secondary small">Akad <?= Html::encode($case->tanggal_akad) ?></div><?php endif ?>
                            <?php if ($case->isWaitingForKk()): ?><div class="text-secondary small">Menunggu KK baru</div><?php endif ?>
                        </td>
                        <td><?= Html::a('Lihat Detail', ['taaruf/view', 'id' => $case->id], ['class' => 'btn btn-sm btn-outline-primary']) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if (!$cases): ?><tr><td colspan="4" class="text-secondary">Belum ada proses Ta’aruf.</td></tr><?php endif ?>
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
