<?php

use yii\helpers\Html;

$unit = $isQuran ? 'ayat' : 'halaman';
$activity = $viewParams['jenis'] === 'tilawati' ? 'dibaca' : 'dimaknai';
$page = $progress['page'];
$pages = $progress['pages'];
?>
<?= Html::hiddenInput('halaman', $page) ?>
<?php if ($progress['numbers']): ?>
    <div class="mengaji-grid">
        <?php foreach ($progress['numbers'] as $number):
            $marked = isset($progress['marked'][$number]);
            $status = ($marked ? 'sudah ' : 'belum ') . $activity;
            ?>
            <?= Html::submitButton(($marked ? '<span aria-hidden="true">✓</span> ' : '') . (int) $number, [
                'class' => 'btn ' . ($marked ? 'btn-primary' : 'btn-outline-secondary'),
                'name' => 'perubahan', 'value' => $number . ':' . ($marked ? '0' : '1'),
                'aria-label' => ucfirst($unit) . " $number, $status", 'aria-pressed' => $marked ? 'true' : 'false',
                'data-mengaji-number' => $number,
            ]) ?>
        <?php endforeach ?>
    </div>
<?php else: ?>
    <p class="text-secondary mb-0"><?= $viewParams['filter'] === 'sudah'
        ? "Belum ada $unit yang sudah $activity." : "Semua $unit sudah $activity." ?></p>
<?php endif ?>
<?php if ($pages > 1): ?>
    <nav class="d-flex justify-content-between align-items-center gap-2 mt-3" aria-label="Navigasi nomor <?= $unit ?>">
        <?= $page > 1 ? Html::a('Sebelumnya', ['kurikulum/index'] + $viewParams + ['halaman' => $page - 1], ['class' => 'btn btn-sm btn-outline-primary']) : '<span></span>' ?>
        <small class="text-secondary">Bagian <?= $page ?> dari <?= $pages ?></small>
        <?= $page < $pages ? Html::a('Berikutnya', ['kurikulum/index'] + $viewParams + ['halaman' => $page + 1], ['class' => 'btn btn-sm btn-outline-primary']) : '<span></span>' ?>
    </nav>
<?php endif ?>
