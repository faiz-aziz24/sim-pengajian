<?php

use common\models\JadwalMateri;
use yii\helpers\Html;

$items = $schedule->getMateri()->with('pemateri.jamaah')->all();
?>
<?php if ($items): ?>
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Materi dan Pemateri</h3></div>
        <div class="card-body row g-3">
            <?php foreach ($items as $item):
                $speaker = $item->pemateri?->jamaah?->nama_lengkap;
                $quran = array_filter([
                    $item->surat,
                    $item->ayat ? 'Ayat ' . $item->ayat : null,
                ], static fn ($value) => $value !== null && $value !== '');
                ?>
                <div class="col-md-4 text-break">
                    <h4 class="mb-1"><?= Html::encode(JadwalMateri::JENIS[$item->jenis] ?? $item->jenis) ?></h4>
                    <?php if ($quran): ?><div><?= Html::encode(implode(' · ', $quran)) ?></div><?php endif ?>
                    <?php if ($item->judul !== null && $item->judul !== ''): ?><div><?= nl2br(Html::encode($item->judul)) ?></div><?php endif ?>
                    <?php if ($speaker): ?><div class="text-secondary">Pemateri <?= Html::encode($speaker) ?></div><?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
