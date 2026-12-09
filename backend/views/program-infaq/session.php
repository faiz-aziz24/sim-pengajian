<?php

use yii\helpers\Html;
use yii\web\View;

$kas = $cash === 'MUDA_MUDI' ? $cash : null;
$cashLabel = $kas ? 'Kas Muda-Mudi' : 'Kas Umum';
$this->title = 'Infaq Pengajian · ' . $schedule->judul_kegiatan;
$rp = static fn ($amount) => 'Rp' . number_format((int)$amount,0,',','.');
$rows = is_array($data['infaq'] ?? null) ? array_values(array_filter($data['infaq'],'is_array')) : [];
$rows = $rows ?: [[]];
$totals = [];
foreach ($history as $entry) {
    $key = $entry['materi_id'] ?? '';
    $totals[$key] = ($totals[$key] ?? 0) + $entry['jumlah_infaq'];
}
$this->registerJs(<<<'JS'
const form = document.querySelector('#infaq-sesi-form');
if (form) {
    const list = form.querySelector('[data-infaq-rows]');
    const add = form.querySelector('[data-add-infaq]');
    let next = list.children.length;
    const renumber = () => {
        for (const row of list.children) row.querySelector('[data-remove-infaq]').hidden = list.children.length === 1;
        add.disabled = list.children.length >= 100;
    };
    add.addEventListener('click', () => {
        const entry = form.querySelector('template').content.cloneNode(true);
        for (const input of entry.querySelectorAll('[data-infaq-field]')) {
            input.name = 'infaq[' + next + '][' + input.dataset.infaqField + ']';
        }
        ++next;
        list.append(entry);
        list.lastElementChild.querySelector('select').focus();
        renumber();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-infaq]');
        if (button && list.children.length > 1) {
            button.closest('fieldset').remove();
            renumber();
        }
    });
    renumber();
}
JS, View::POS_END);
$renderRow = function ($index,array $row) use ($positions,$sessions): string {
    $fields = array_filter($row,'is_scalar');
    $prefix = 'infaq[' . $index . ']';
    return '<fieldset class="border rounded p-3 mb-3"><div class="row g-2">'
        . '<div class="col-md-4">' . Html::label('Sesi',null,['class'=>'form-label'])
        . Html::dropDownList($prefix . '[materi_id]',$fields['materi_id'] ?? null,$sessions,[
            'class'=>'form-select','required'=>true,'prompt'=>'Pilih sesi','aria-label'=>'Sesi','data-infaq-field'=>'materi_id',
        ]) . '</div><div class="col-md-4">' . Html::label('Pos Infaq',null,['class'=>'form-label'])
        . Html::dropDownList($prefix . '[pos_infaq_id]',$fields['pos_infaq_id'] ?? null,$positions,[
            'class'=>'form-select','required'=>true,'prompt'=>'Pilih pos','aria-label'=>'Pos Infaq','data-infaq-field'=>'pos_infaq_id',
        ]) . '</div><div class="col-md-4">' . Html::label('Nominal (Rp)',null,['class'=>'form-label'])
        . Html::input('number',$prefix . '[nominal]',$fields['nominal'] ?? '',[
            'class'=>'form-control','required'=>true,'min'=>1,'step'=>1,'aria-label'=>'Nominal','data-infaq-field'=>'nominal',
        ]) . '</div><div class="col-md-10">' . Html::label('Catatan (opsional)',null,['class'=>'form-label'])
        . Html::textInput($prefix . '[catatan]',$fields['catatan'] ?? '',[
            'class'=>'form-control','maxlength'=>255,'aria-label'=>'Catatan','data-infaq-field'=>'catatan',
        ]) . '</div><div class="col-md-2 align-self-end">'
        . Html::button('Hapus baris',['class'=>'btn btn-outline-secondary','data-remove-infaq'=>true]) . '</div></div></fieldset>';
};
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Daftar Infaq Pengajian',['program-infaq/pengajian','kas'=>$kas],['class'=>'btn btn-outline-secondary']) ?>
    <?= Html::a('Penyaluran Berjenjang',['keuangan/penyaluran','kas'=>$kas],['class'=>'btn btn-outline-primary']) ?>
</div>
<?php if ($schedule->status_kegiatan !== 'CANCELLED' && $sessions): ?>
    <div class="card mb-3">
        <div class="card-header"><h2 class="card-title">Catat Infaq Sesi · <?= Html::encode($cashLabel . ' ' . ucfirst(strtolower($schedule->tingkat))) ?></h2></div>
        <?= Html::beginForm(['program-infaq/sesi','id'=>$schedule->id,'kas'=>$kas],'post',['id'=>'infaq-sesi-form']) ?>
        <?= Html::hiddenInput('referensi',is_string($data['referensi'] ?? null) ? $data['referensi'] : bin2hex(random_bytes(20))) ?>
        <div class="card-body">
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
            <div data-infaq-rows>
                <?php foreach ($rows as $index=>$row): ?><?= $renderRow($index,$row) ?><?php endforeach ?>
            </div>
            <template><?= $renderRow(0,[]) ?></template>
            <?= Html::button('Tambah Baris Infaq',['class'=>'btn btn-outline-primary','data-add-infaq'=>true]) ?>
        </div>
        <div class="card-footer"><?= Html::submitButton('Simpan Infaq',['class'=>'btn btn-primary']) ?></div>
        <?= Html::endForm() ?>
    </div>
<?php elseif (!$sessions): ?>
    <div class="alert alert-info">Tambahkan materi atau sesi pada jadwal agar infaq sesi dapat dicatat.</div>
<?php endif ?>
<div class="card table-responsive">
    <div class="card-header"><h2 class="card-title">Total Infaq <?= $rp(array_sum(array_column($history,'jumlah_infaq'))) ?></h2></div>
    <?php if ($totals): ?><div class="card-body d-flex flex-wrap gap-3">
        <?php foreach ($totals as $id=>$total): ?>
            <div><?= Html::encode($sessions[$id] ?? 'Agenda umum') ?> <strong><?= $rp($total) ?></strong></div>
        <?php endforeach ?>
    </div><?php endif ?>
    <table class="table card-table">
        <thead><tr><th>Sesi</th><th>Pos Infaq</th><th>Nominal</th><th>Catatan</th></tr></thead>
        <tbody>
        <?php foreach ($history as $entry): ?>
            <tr><td><?= Html::encode($sessions[$entry['materi_id']] ?? 'Agenda umum') ?></td>
                <td><?= Html::encode($entry['nama_pos'] ?? '—') ?></td><td><?= $rp($entry['jumlah_infaq']) ?></td>
                <td><?= Html::encode($entry['catatan'] ?? '—') ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$history): ?><tr><td colspan="4" class="text-secondary">Belum ada infaq.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
