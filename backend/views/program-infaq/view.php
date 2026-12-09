<?php

use common\services\ProgramInfaqService as Infaq;
use yii\helpers\Html;

$this->title = $program['nama'];
$rp = static fn ($amount) => 'Rp' . number_format((int)$amount,0,',','.');
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Program',['program-infaq/index'],['class'=>'btn btn-outline-secondary']) ?>
    <?= Html::a('Penyaluran Berjenjang',['keuangan/penyaluran'],['class'=>'btn btn-outline-primary']) ?>
</div>
<div class="card mb-3"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-4">Pos dan tujuan akhir</dt><dd class="col-sm-8"><?= Html::encode($program['pos'] . ' · ' . $program['tujuan']) ?></dd>
        <dt class="col-sm-4">Skema</dt><dd class="col-sm-8"><?= Html::encode(Infaq::SCHEMES[$program['skema']]) ?></dd>
        <dt class="col-sm-4">Mulai</dt><dd class="col-sm-8"><?= Html::encode($program['mulai']) ?></dd>
        <dt class="col-sm-4">Jatuh tempo</dt><dd class="col-sm-8"><?= Html::encode($program['jatuh_tempo'] ?? '—') ?></dd>
    </dl>
</div></div>
<div class="card table-responsive">
    <table class="table card-table">
        <thead><tr><th>Kelompok</th><th>Target pokok</th><th>Pokok terbayar</th><th>Sisa pokok</th><th>Sukarela</th><th>Kas Kelompok</th><th>Diterima di tujuan</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($groups as $group): ?>
            <tr>
                <td><?= Html::encode($group['nama']) ?></td>
                <td><?= $group['approval'] ? $rp($group['wajib']) : ($program['skema'] === 'BOBOT' ? $rp($program['nominal']) : '—') ?></td>
                <td><?= $group['approval'] ? $rp($group['pokok']) : '—' ?></td>
                <td><?= $group['approval'] ? $rp($group['wajib'] - $group['pokok']) : '—' ?></td>
                <td><?= $group['approval'] ? $rp($group['sukarela']) : '—' ?></td>
                <td><?= $group['approval'] ? $rp($group['pembulatan']) : '—' ?></td>
                <td><?= $group['approval'] ? $rp($program['tujuan'] === 'KELOMPOK' ? $group['pokok'] + $group['sukarela'] : $group['diterima']) : '—' ?></td>
                <td><?= $canOpen ? Html::a($group['approval'] ? 'Buka Tagihan' : 'Siapkan Tagihan',[
                    'program-infaq/kelompok','id'=>$program['id'],'kelompok'=>$group['id'],
                ],['class'=>'btn btn-sm btn-outline-primary']) : ($group['approval'] ? 'Disahkan' : 'Belum disahkan') ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$groups): ?><tr><td colspan="8" class="text-secondary">Belum ada Kelompok dalam cakupan program.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
