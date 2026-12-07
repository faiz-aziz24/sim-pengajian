<?php

use common\services\PpgMonitoringService;
use yii\helpers\Html;
use yii\widgets\LinkPager;

$this->title = 'Monitoring Capaian PPG';
$periodOptions = [];
foreach ($periods as $item) {
    $periodOptions[$item->id] = $item->label;
}
$groupLabel = $mode === 'jenjang' ? 'Jenjang' : 'Fase';
$numbers = static fn ($number, $precision = 0) => number_format((float) $number, $precision, ',', '.');
$series = $period ? [$period] : [];
if ($comparison) {
    $series[] = $comparison;
}
?>

<div class="mb-3"><?= Html::a('‹ Daftar Kelas', ['ppg-operasional/index', 'periode' => $period?->id]) ?></div>
<div class="card mb-3">
    <div class="card-body">
        <?php if (!$period): ?>
            <p class="mb-0 text-secondary">Monitoring tersedia setelah periode tahun ajaran dan semester dibuat.</p>
        <?php else: ?>
            <?= Html::beginForm(['ppg-laporan/monitoring'], 'get', ['class' => 'row g-3 align-items-end']) ?>
            <?php foreach ([
                'wilayah' => ['Wilayah', $requestedTerritory, $territories, $role->scopeLabel()],
                'periode' => ['Semester utama', $period->id, $periodOptions, null],
                'banding' => ['Semester pembanding', $comparison?->id, $periodOptions, 'Tanpa pembanding'],
                'grup' => ['Tampilkan per', $mode, ['fase' => 'Fase', 'jenjang' => 'Jenjang'], null],
            ] as $field => [$label, $selected, $options, $prompt]): ?>
                <div class="<?= $field === 'wilayah' ? 'col-lg-4 col-md-6' : 'col-lg-2 col-md-6' ?>">
                    <?= Html::label($label, $field, ['class' => 'form-label']) ?>
                    <?= Html::dropDownList($field, $selected, $options, ['id' => $field, 'class' => 'form-select', 'prompt' => $prompt]) ?>
                </div>
            <?php endforeach ?>
            <div class="col-lg-2"><?= Html::submitButton('Terapkan', ['class' => 'btn btn-primary']) ?></div>
            <?= Html::endForm() ?>
        <?php endif ?>
    </div>
</div>

<?php if ($period): ?>
<section class="card mb-3">
    <div class="card-header"><h2 class="card-title">Ketuntasan Target · <?= Html::encode($period->label) ?></h2></div>
    <div class="card-body">
        <p class="text-secondary">Persentase dihitung dari jumlah butir Lancar/Tuntas dibagi seluruh butir yang ditugaskan kepada generus. Butir yang belum dicatat ikut dihitung dalam total.</p>
        <div class="table-responsive">
            <table class="table table-vcenter">
                <thead><tr><th scope="col"><?= Html::encode($groupLabel) ?></th>
                    <?php foreach (PpgMonitoringService::COMPONENTS as $component): ?><th scope="col"><?= Html::encode($component) ?></th><?php endforeach ?>
                </tr></thead>
                <tbody>
                <?php foreach ($groups as $key => $name): ?>
                    <tr><th scope="row"><?= Html::encode($name) ?></th>
                        <?php foreach (array_keys(PpgMonitoringService::COMPONENTS) as $component):
                            $stat = $completion[$key][$component] ?? [];
                            $assigned = $stat['target'] ?? 0;
                            $finished = $stat['tuntas'] ?? 0;
                            ?>
                            <td><?php if ($assigned): ?>
                                <strong><?= $numbers(100 * $finished / $assigned, 1) ?>%</strong>
                                <span class="d-block text-secondary"><?= $numbers($finished) ?> dari <?= $numbers($assigned) ?> butir</span>
                            <?php else: ?>—<?php endif ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="card mb-3">
    <div class="card-header"><h2 class="card-title">Perbandingan Rerata Skor per Domain</h2></div>
    <div class="card-body">
        <p class="text-secondary">Skala 1–5. Rata-rata dihitung dari nilai yang sudah diisi. Tanda — berarti belum ada nilai.</p>
        <?php if (!$scores): ?>
            <p class="mb-0">Belum ada nilai untuk periode dan wilayah ini.</p>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <?php foreach ($series as $index => $item): ?>
                    <span><span class="badge <?= $index ? 'bg-azure' : 'bg-blue' ?>" aria-hidden="true">&nbsp;</span> <?= Html::encode($item->label) ?></span>
                <?php endforeach ?>
            </div>
            <div class="row g-3">
                <?php foreach ($domains as $domain => $label): ?>
                    <div class="col-lg-6">
                        <section class="border rounded p-3 h-100">
                            <h3 class="h4 mb-3"><?= Html::encode($label) ?></h3>
                            <?php foreach ($groups as $key => $name): ?>
                                <div class="mb-3">
                                    <div class="fw-semibold mb-1"><?= Html::encode($name) ?></div>
                                    <?php foreach ($series as $index => $item):
                                        $score = $scores[$domain][$key][$item->id] ?? null;
                                        $value = $score ? (float) $score['rerata'] : 0;
                                        ?>
                                        <div class="ppg-chart-row">
                                            <span class="visually-hidden"><?= Html::encode($item->label) ?></span>
                                            <div class="progress ppg-chart-track" aria-hidden="true">
                                                <div class="progress-bar <?= $index ? 'bg-azure' : 'bg-blue' ?>"
                                                    style="width:<?= (int) round($value * 20) ?>%"></div>
                                            </div>
                                            <span class="small text-nowrap"><?php if ($score): ?>
                                                <?= $numbers($value, 2) ?> <span class="text-secondary">(<?= $numbers($score['jumlah']) ?> nilai)</span>
                                            <?php else: ?>—<?php endif ?></span>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            <?php endforeach ?>
                        </section>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<section class="card">
    <div class="card-header"><h2 class="card-title">Indikator Prioritas · <?= Html::encode($period->label) ?></h2></div>
    <p class="card-body text-secondary pb-0 mb-2">Butir dengan skor 1 atau 2 untuk bahan pembinaan dan Nasehat 5 Unsur. Butir dengan skor 1 ditampilkan lebih dulu.</p>
    <?php if (!$low): ?>
        <p class="card-body mb-0">Belum ada indikator dengan skor 1–2 pada pilihan ini.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th scope="col">Jenjang</th><th scope="col">Domain</th><th scope="col">Indikator</th><th scope="col">Skor 1</th>
                    <th scope="col">Skor 2</th><th scope="col">Skor 1–2 / terisi</th><th scope="col">Rerata</th></tr></thead>
                <tbody><?php foreach ($low as $row): ?><tr>
                    <td><?= Html::encode($row['nama_jenjang']) ?></td>
                    <td><?= Html::encode($row['nama_domain']) ?></td>
                    <td><span class="small text-secondary d-block"><?= Html::encode($row['kode_indikator']) ?></span><?= Html::encode($row['indikator']) ?></td>
                    <td><?= $numbers($row['skor1']) ?></td><td><?= $numbers($row['skor2']) ?></td>
                    <td><?= $numbers($row['rendah']) ?> / <?= $numbers($row['jumlah']) ?></td><td><?= $numbers($row['rerata'], 2) ?></td>
                </tr><?php endforeach ?></tbody>
            </table>
        </div>
        <?php if ($pages->pageCount > 1): ?><div class="card-footer"><?= LinkPager::widget([
            'pagination' => $pages, 'linkOptions' => ['class' => 'page-link'], 'linkContainerOptions' => ['class' => 'page-item'],
        ]) ?></div><?php endif ?>
    <?php endif ?>
</section>
<?php endif ?>
