<?php

use common\models\PpgJurnalKbm;
use yii\helpers\Html;
use yii\widgets\LinkPager;

$this->title = 'Jurnal KBM · ' . $label;
?>
<?= $this->render('_tabs', ['class' => $class, 'tab' => 'jurnal']) ?>
<div class="card">
    <div class="card-header justify-content-between">
        <h2 class="card-title"><?= Html::encode($class->kelompok->nama_kelompok) ?></h2>
        <?php if ($canWrite): ?>
            <?= Html::a('Catat KBM', ['ppg-operasional/jurnal-form', 'id' => $class->id], ['class' => 'btn btn-primary']) ?>
        <?php endif ?>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Target atau kegiatan</th><th>Pelaksanaan</th><th>JPL</th><th>Pengisi</th>
                <?php if ($canWrite): ?><th>Aksi</th><?php endif ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $entry): ?>
                <tr>
                    <td><?= Html::encode(Yii::$app->formatter->asDate($entry['mulai']) . ($entry['mulai'] !== $entry['selesai']
                        ? ' – ' . Yii::$app->formatter->asDate($entry['selesai']) : '')) ?></td>
                    <td><?= Html::encode(PpgJurnalKbm::FREKUENSI[$entry['frekuensi']]) ?></td>
                    <td><?= Html::encode($entry['target'] ?? PpgJurnalKbm::KEGIATAN[$entry['kegiatan']]) ?></td>
                    <td>
                        <?= nl2br(Html::encode($entry['materi_disampaikan'])) ?>
                        <?php if ($entry['catatan']): ?><div class="small text-secondary"><?= nl2br(Html::encode($entry['catatan'])) ?></div><?php endif ?>
                    </td>
                    <td><?= Html::encode($entry['jpl'] ?? '—') ?></td>
                    <td><?= Html::encode($entry['pengisi']) ?></td>
                    <?php if ($canWrite): ?>
                        <td><?= Html::a('Edit', ['ppg-operasional/jurnal-form', 'id' => $class->id, 'catatan' => $entry['id']],
                            ['class' => 'btn btn-sm btn-outline-primary']) ?></td>
                    <?php endif ?>
                </tr>
            <?php endforeach ?>
            <?php if (!$rows): ?><tr><td colspan="<?= $canWrite ? 7 : 6 ?>" class="text-secondary">Belum ada catatan KBM.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages->pageCount > 1): ?>
        <div class="card-footer"><?= LinkPager::widget(['pagination' => $pages, 'hideOnSinglePage' => true,
            'linkOptions' => ['class' => 'page-link'], 'linkContainerOptions' => ['class' => 'page-item']]) ?></div>
    <?php endif ?>
</div>
