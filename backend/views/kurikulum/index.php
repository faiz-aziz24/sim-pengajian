<?php

use backend\assets\TablerAsset;
use common\services\CapaianMengajiService;
use yii\helpers\{Html, Url};

$this->title = 'Capaian Mengaji';
$this->registerJsFile(Url::base() . '/js/capaian-mengaji.js', ['depends' => [TablerAsset::class]]);
$this->registerCss('
    .mengaji-list { max-height: 14rem; overflow: auto; }
    .mengaji-list [hidden] { display: none !important; }
    .mengaji-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(3.5rem, 1fr)); gap: .5rem; }
    .mengaji-grid .btn { min-height: 2.75rem; padding-inline: .25rem; }
    @media (min-width: 992px) { .mengaji-list { max-height: 30rem; } }
');
$kind = $viewParams['jenis'];
$listTitle = $isQuran ? 'Daftar Surat' : ($kind === 'tilawati' ? 'Daftar Jilid' : 'Daftar Kitab');
$unit = $isQuran ? 'ayat' : 'halaman';
$activity = $kind === 'tilawati' ? 'dibaca' : 'dimaknai';
$percentageText = static fn (float $percentage): string => rtrim(rtrim(number_format($percentage, 1, ',', ''), '0'), ',') . '%';
?>
<nav class="nav nav-tabs mb-3" aria-label="Jenis capaian">
    <?php foreach ($categories as $code => $label): ?>
        <?= Html::a($label, ['kurikulum/index', 'jenis' => $code], [
            'class' => 'nav-link' . ($code === $kind ? ' active' : ''),
            'aria-current' => $code === $kind ? 'page' : null,
        ]) ?>
    <?php endforeach ?>
</nav>
<div class="row g-3" data-mengaji>
    <div class="col-12 col-lg-4">
        <section class="card">
            <div class="card-header"><h2 class="card-title"><?= Html::encode($listTitle) ?></h2></div>
            <?php if ($items): ?>
                <div class="card-body pb-2">
                    <label for="mengaji-search" class="visually-hidden"><?= $isQuran ? 'Cari surat' : 'Cari judul' ?></label>
                    <input type="search" class="form-control" id="mengaji-search" data-mengaji-search
                        placeholder="<?= $isQuran ? 'Cari nama atau nomor surat' : 'Cari judul atau edisi' ?>">
                </div>
                <div class="list-group list-group-flush mengaji-list" data-mengaji-list>
                    <?php foreach ($items as $entry):
                        $active = (string) ($selected['id'] ?? '') === (string) $entry['id'];
                        $pct = CapaianMengajiService::percentage((int) $entry['selesai'], (int) $entry['jumlah']);
                        ?>
                        <a href="<?= Html::encode(Url::to(['kurikulum/index', 'jenis' => $kind, 'item' => $entry['id']])) ?>"
                            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2"
                            <?= $active ? 'aria-current="page" data-mengaji-current' : '' ?>>
                            <span data-mengaji-search-text>
                                <strong><?= Html::encode($entry['judul']) ?></strong>
                                <?php if ($entry['edisi'] !== ''): ?><small class="d-block text-secondary"><?= Html::encode($entry['edisi']) ?></small><?php endif ?>
                                <?php if (!$isQuran): ?><small class="d-block text-secondary"><?= (int) $entry['jumlah'] ?> halaman</small><?php endif ?>
                            </span>
                            <span class="badge <?= $active ? 'bg-primary text-white' : 'bg-primary-lt' ?>" data-mengaji-list-percent>
                                <?= Html::encode($percentageText($pct)) ?>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
                <p class="text-secondary px-3 pt-2" data-mengaji-no-results hidden>Materi tidak ditemukan.</p>
            <?php endif ?>
            <?php if ($newBook): ?>
                <?= $this->render('_buku', ['book' => $newBook, 'open' => !$items]) ?>
            <?php endif ?>
        </section>
    </div>
    <div class="col-12 col-lg-8">
        <?php if ($selected): ?>
            <section class="card" aria-labelledby="mengaji-title">
                <div class="card-body">
                    <h2 class="h3 mb-1" id="mengaji-title"><?= Html::encode($isQuran ? 'Surat ' . $selected['judul'] : $selected['judul']) ?></h2>
                    <?php if ($selected['edisi'] !== ''): ?>
                        <p class="text-secondary mb-2"><?= Html::encode($selected['edisi']) ?></p>
                    <?php endif ?>
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <p class="text-secondary mb-1"><span data-mengaji-count><?= $progress['done'] ?> dari <?= $progress['total'] ?></span> <?= $unit ?> sudah <?= $activity ?></p>
                        <strong data-mengaji-percent><?= Html::encode($percentageText($progress['percentage'])) ?></strong>
                    </div>
                    <progress class="w-100" max="<?= $progress['total'] ?>" value="<?= $progress['done'] ?>"
                        data-mengaji-progress aria-label="Capaian <?= $unit ?>"></progress>
                    <nav class="btn-group my-3" aria-label="Filter <?= $unit ?>">
                        <?php foreach (CapaianMengajiService::FILTERS as $filter => $label):
                            $active = $filter === $viewParams['filter'];
                            ?>
                            <?= Html::a($label, ['kurikulum/index'] + array_replace($viewParams, ['filter' => $filter]), [
                                'class' => 'btn btn-sm ' . ($active ? 'btn-primary' : 'btn-outline-primary'),
                                'aria-current' => $active ? 'page' : null,
                            ]) ?>
                        <?php endforeach ?>
                    </nav>
                    <?= Html::beginForm(['kurikulum/tandai'], 'post', ['data-mengaji-form' => true]) ?>
                    <?php foreach ($viewParams as $key => $value): ?><?= Html::hiddenInput($key, $value) ?><?php endforeach ?>
                    <div data-mengaji-buttons><?= $this->render('_tombol', compact('progress', 'viewParams', 'isQuran')) ?></div>
                    <?= Html::endForm() ?>
                    <p class="small text-secondary mb-0 mt-3" role="status" aria-live="polite" tabindex="-1" data-mengaji-status></p>
                </div>
                <?php if ($editBook): ?>
                    <?= $this->render('_buku', ['book' => $editBook, 'open' => false]) ?>
                <?php endif ?>
            </section>
        <?php else: ?>
            <div class="card"><div class="card-body text-secondary">
                <?= $newBook ? 'Tambahkan materi beserta jumlah halaman sesuai edisinya.' : 'Belum ada materi dalam katalog ini.' ?>
            </div></div>
        <?php endif ?>
    </div>
</div>
