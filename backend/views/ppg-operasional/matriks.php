<?php

use backend\assets\TablerAsset;
use common\models\PpgIndikator;
use yii\helpers\{Html, Url};
use yii\widgets\LinkPager;

$assessment = $mode === 'nilai';
$this->title = ($assessment ? 'Lembar Prestasi' : 'Progres Individu') . ' · ' . $label;
if ($canWrite) {
    $this->registerJsFile(Url::base() . '/js/ppg-matriks.js', ['depends' => [TablerAsset::class]]);
}
$route = ['ppg-operasional/matriks', 'id' => $class->id, 'mode' => $mode];
$pagination = ['hideOnSinglePage' => true, 'linkOptions' => ['class' => 'page-link'], 'linkContainerOptions' => ['class' => 'page-item']];
?>
<?= $this->render('_tabs', ['class' => $class, 'tab' => $mode]) ?>
<div class="card">
    <div class="card-header flex-wrap gap-2 justify-content-between">
        <div>
            <h2 class="card-title"><?= Html::encode($class->kelompok->nama_kelompok) ?></h2>
            <div class="text-secondary"><?= Html::encode($class->periode->label) ?></div>
        </div>
        <?= Html::beginForm($route, 'get', ['class' => 'd-flex align-items-center gap-2']) ?>
        <?= Html::label($assessment ? 'Domain' : 'Komponen', 'filter', ['class' => 'form-label mb-0']) ?>
        <?= Html::dropDownList('filter', $filter, $choices, ['id' => 'filter', 'class' => 'form-select w-auto']) ?>
        <?= Html::submitButton('Tampilkan', ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::endForm() ?>
    </div>
    <?php if (!$rows || !$columns): ?>
        <div class="card-body text-secondary"><?= !$rows ? 'Belum ada generus yang diplotting ke kelas ini.' : 'Belum ada butir pada acuan kelas untuk pilihan ini.' ?></div>
    <?php else: ?>
        <form method="post" action="<?= Html::encode(Url::to(['ppg-operasional/simpan-matriks', 'id' => $class->id, 'mode' => $mode])) ?>" data-ppg-matrix>
            <?php if ($assessment): ?>
                <div class="card-body d-flex flex-wrap gap-3 py-2 small">
                    <?php foreach ($scale as $value => $name): ?><span><strong><?= $value ?></strong> <?= Html::encode($name) ?></span><?php endforeach ?>
                </div>
            <?php endif ?>
            <div class="table-responsive ppg-matrix-scroll" tabindex="0" aria-label="Matriks <?= $assessment ? 'prestasi' : 'progres' ?>">
                <table class="table table-bordered table-vcenter card-table ppg-matrix">
                    <thead><tr>
                        <th scope="col" class="ppg-matrix-student">Generus</th>
                        <?php foreach ($columns as $column): ?>
                            <th scope="col" id="ppg-item-<?= (int)$column['id'] ?>">
                                <span class="d-block text-secondary"><?= Html::encode($column['kode']) ?></span>
                                <?= Html::encode($column['uraian']) ?>
                                <?php if ($assessment): ?>
                                    <small class="d-block text-secondary"><?= Html::encode(PpgIndikator::METODE[$column['metode_penilaian']]) ?></small>
                                <?php endif ?>
                                <?php if (!empty($column['catatan_rubrik'])): ?>
                                    <details class="small"><summary>Rubrik</summary><?= Html::encode($column['catatan_rubrik']) ?></details>
                                <?php endif ?>
                            </th>
                        <?php endforeach ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <th scope="row" id="ppg-member-<?= (int)$row['id'] ?>" class="ppg-matrix-student"><?= Html::encode($row['nama_lengkap']) ?></th>
                            <?php foreach ($columns as $column):
                                $value = $values[$row['id']][$column['id']] ?? ($assessment ? null : 0);
                                $labelled = 'ppg-member-' . $row['id'] . ' ppg-item-' . $column['id'];
                                ?>
                                <td>
                                    <?php if ($canWrite): ?>
                                        <?= Html::dropDownList(null, $value, $assessment ? array_combine(array_keys($scale), array_keys($scale)) : $scale, [
                                            'class' => 'form-select form-select-sm', 'prompt' => $assessment ? '—' : null, 'aria-labelledby' => $labelled,
                                            'data-ppg-member' => (string) $row['id'], 'data-ppg-item' => (string) $column['id'],
                                            'data-ppg-original' => (string) $value,
                                        ]) ?>
                                    <?php else: ?>
                                        <?= Html::encode($scale[$value] ?? '—') ?>
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php if ($canWrite): ?>
                <div class="card-footer d-flex flex-wrap align-items-center gap-3">
                    <?= Html::submitButton('Simpan Perubahan', ['class' => 'btn btn-primary', 'disabled' => true]) ?>
                    <span role="status" aria-live="polite" data-ppg-status></span>
                    <noscript>Aktifkan JavaScript untuk menyimpan perubahan matriks.</noscript>
                </div>
            <?php endif ?>
        </form>
    <?php endif ?>
    <?php if ($rowsPage->pageCount > 1 || $columnsPage->pageCount > 1): ?>
        <div class="card-footer d-flex flex-wrap justify-content-between gap-3">
            <?php if ($rowsPage->pageCount > 1): ?>
                <div>Halaman generus <?= LinkPager::widget(['pagination' => $rowsPage] + $pagination) ?></div>
            <?php endif ?>
            <?php if ($columnsPage->pageCount > 1): ?>
                <div>Halaman butir <?= LinkPager::widget(['pagination' => $columnsPage] + $pagination) ?></div>
            <?php endif ?>
        </div>
    <?php endif ?>
</div>
