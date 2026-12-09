<?php

use backend\assets\AdminTableAsset;
use backend\assets\PengeluaranFormAsset;
use yii\helpers\{Html, Url};

$kas = $cash === 'MUDA_MUDI' ? $cash : null;
$this->title = match ($section) {
    'pengeluaran' => 'Pengeluaran Kas',
    'penyaluran' => 'Penyaluran Berjenjang',
    'alokasi' => 'Alokasi dari Kas Umum',
    default => 'Catat Sodaqoh',
};
if ($kas) {
    $this->title .= ' Muda-Mudi';
}
AdminTableAsset::register($this);
if ($section === 'pengeluaran') {
    PengeluaranFormAsset::register($this);
}
?>
<?php if ($kas): ?>
    <?= $this->render('_nav-muda-mudi', ['active' => $section]) ?>
<?php elseif ($section !== 'pengeluaran'): ?>
    <nav class="nav nav-tabs mb-3" aria-label="Kas Umum">
        <?php foreach (['sodaqoh' => 'Penerimaan', 'penyaluran' => 'Penyaluran Berjenjang', 'alokasi' => 'Alokasi ke Muda-Mudi'] as $tab => $label): ?>
            <?= Html::a($label, ['keuangan/' . $tab], [
                'class' => 'nav-link' . ($section === $tab ? ' active' : ''),
                'aria-current' => $section === $tab ? 'page' : null,
            ]) ?>
        <?php endforeach ?>
    </nav>
<?php endif ?>
<?php if ($section === 'pengeluaran'): ?>
    <div class="alert alert-success" role="status" data-expense-success hidden></div>
<?php endif ?>
<div class="card">
    <?php if ($section === 'alokasi' && !$kas): ?>
        <div class="card-header justify-content-end">
            <?= Html::a('Salurkan ke Kas Muda-Mudi', ['keuangan/alokasi-form'], ['class' => 'btn btn-primary']) ?>
        </div>
    <?php endif ?>
    <?php if ($section === 'pengeluaran' || ($section === 'sodaqoh' && $canRecord)): ?>
        <div class="card-header justify-content-end">
            <?= Html::a($section === 'sodaqoh' ? 'Tambah Sodaqoh' : 'Tambah Pengeluaran',
                ['keuangan/' . $section . '-form', 'kas' => $kas], ['class' => 'btn btn-primary', 'data-expense-open' => $section === 'pengeluaran']) ?>
        </div>
    <?php endif ?>
    <div class="card-body">
        <p id="admin-table-status" class="text-secondary" role="status">Memuat daftar data…</p>
        <div class="table-responsive">
            <table class="table table-vcenter table-hover w-100" data-order-desc="0"
                data-admin-table="<?= Html::encode(Url::to(['keuangan/data', 'section' => $section, 'kas' => $kas])) ?>">
                <thead>
                    <tr>
                        <?php foreach ($columns as $field => $label): ?>
                            <th scope="col" data-field="<?= Html::encode($field) ?>"><?= Html::encode($label) ?></th>
                        <?php endforeach ?>
                        <th scope="col" data-field="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<?php if ($section === 'pengeluaran'): ?>
    <dialog class="expense-dialog card" aria-labelledby="expense-dialog-title" data-expense-dialog>
        <div class="card-header justify-content-between">
            <h2 id="expense-dialog-title" class="card-title">Pengeluaran Kas</h2>
            <button type="button" class="btn-close" aria-label="Tutup formulir" data-expense-close autofocus></button>
        </div>
        <div data-expense-content></div>
    </dialog>
<?php endif ?>
