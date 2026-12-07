<?php

use common\models\PpgNilaiPrestasi;
use yii\helpers\Html;

$number = static fn ($value) => $value === null ? '—' : number_format($value, 2, ',', '.');
$identity = [
    ['Nama Generus', $member['nama_lengkap'], 'Jenjang Kelas', $report['level']],
    ['Kelompok / Desa', $class->kelompok->nama_kelompok . ' / ' . $class->kelompok->desa->nama_desa,
        'Semester / Tahun Ajaran', $class->periode->semester . ' / ' . $class->periode->tahun_ajaran],
    ['Wali Kelas', $report['wali'] ?? '—', 'Muballigh Pengampu', $report['muballigh'] ?? '—'],
];
?>
<style>
    body { font-family: dejavusans, sans-serif; font-size: 9pt; color: #182126; background: #fff; }
    .letterhead { text-align: center; border-bottom: 1.3pt solid #182126; padding-bottom: 3mm; margin-bottom: 3mm; }
    .organization { font-size: 10pt; font-weight: bold; }
    .title { font-size: 13pt; margin: 1.5mm 0 0; line-height: 1.22; }
    .draft { border: .65pt solid #59636a; background: #f2f4f5; padding: 2mm; margin-bottom: 3mm; text-align: center; }
    table { width: 100%; border-collapse: collapse; }
    .identity { margin-bottom: 4mm; }
    .identity td { border: .55pt solid #67727a; padding: 1.65mm 1.9mm; }
    .identity .key { width: 19%; font-weight: bold; background: #f2f4f5; }
    .identity .value { width: 31%; }
    .score-grid th, .score-grid td, .summary th, .summary td { border: .55pt solid #59636a; padding: 1.4mm 1.6mm; vertical-align: middle; }
    .score-grid th, .summary th { background: #e5e9eb; }
    .score-grid .domain { background: #eef0f1; font-weight: bold; letter-spacing: .2pt; }
    .score-grid .mark { text-align: center; width: 6%; }
    .hit { background-color: #cbd1d4; font-weight: bold; font-size: 11pt; }
    .section { font-size: 10pt; margin: 4mm 0 1.6mm; }
    .summary th { text-align: left; }
    .summary td { text-align: center; }
    .legend { font-size: 8pt; margin: 1.6mm 0; }
    .notes { border: .55pt solid #59636a; padding: 2mm; }
    .signatures { margin-top: 5mm; page-break-inside: avoid; }
    .signatures td { text-align: center; vertical-align: top; width: 33.33%; font-weight: bold; padding: 0 2mm 1.7mm; }
    .signatures .room td { height: 17mm; }
</style>
<div class="letterhead">
    <div class="organization">PENGGERAK PEMBINA GENERUS (PPG)</div>
    <h1 class="title">LEMBAR PRESTASI PENCAPAIAN TARGET<br>PEMBINAAN GENERUS</h1>
</div>
<?php if (!$report['complete']): ?><div class="draft"><strong>DRAF</strong> · Penilaian belum lengkap</div><?php endif ?>
<table class="identity">
    <tbody>
    <?php foreach ($identity as [$firstLabel, $firstValue, $secondLabel, $secondValue]): ?><tr>
        <td class="key"><?= Html::encode($firstLabel) ?></td><td class="value"><?= Html::encode($firstValue) ?></td>
        <td class="key"><?= Html::encode($secondLabel) ?></td><td class="value"><?= Html::encode($secondValue) ?></td>
    </tr><?php endforeach ?>
    </tbody>
</table>

<table class="score-grid" autosize="1">
    <thead>
        <tr><th rowspan="2" style="width:16%">ASPEK</th><th rowspan="2" style="width:14%">TARGET</th>
            <th rowspan="2" style="width:40%">INDIKATOR</th><th colspan="5">SKOR</th></tr>
        <tr><?php foreach (array_keys(PpgNilaiPrestasi::SKALA) as $score): ?><th class="mark"><?= $score ?></th><?php endforeach ?></tr>
    </thead>
    <tbody>
    <?php foreach ($report['domains'] as $domain): ?>
        <?php $domainLabel = str_replace('/', '/<br>', Html::encode(mb_strtoupper($domain['name']))); ?>
        <?php if (!$domain['rows']): ?>
            <tr><td class="domain"><?= $domainLabel ?></td><td colspan="7">Belum ada indikator pada acuan kelas.</td></tr>
        <?php endif ?>
        <?php foreach ($domain['rows'] as $index => $indicator): ?>
            <tr>
                <td class="domain"><?= $index === 0 ? $domainLabel : '&nbsp;' ?></td>
                <td><?= Html::encode($indicator['kode_indikator']) ?></td>
                <td><?= nl2br(Html::encode($indicator['indikator'])) ?></td>
                <?php foreach (array_keys(PpgNilaiPrestasi::SKALA) as $score):
                    $marked = (int) $indicator['nilai'] === $score;
                    ?>
                    <td class="mark<?= $marked ? ' hit' : '' ?>"><?= $marked ? '✓' : '&nbsp;' ?></td>
                <?php endforeach ?>
            </tr>
        <?php endforeach ?>
    <?php endforeach ?>
    </tbody>
</table>
<p class="legend"><?php foreach (PpgNilaiPrestasi::SKALA as $score => $label): ?><?= $score ?> <?= Html::encode($label) ?>&nbsp;&nbsp;<?php endforeach ?></p>

<h2 class="section">Rekapitulasi</h2>
<table class="summary">
    <thead><tr><th>Aspek</th><th>Indikator terisi</th><th>Rata-rata</th></tr></thead>
    <tbody>
    <?php foreach ($report['domains'] as $domain): ?><tr>
        <td style="text-align:left"><?= Html::encode($domain['name']) ?></td>
        <td><?= $domain['filled'] ?> / <?= count($domain['rows']) ?></td><td><?= $number($domain['average']) ?></td>
    </tr><?php endforeach ?>
    <tr><th>Predikat keseluruhan</th><td><?= Html::encode($report['predicate'] ?? 'Belum lengkap') ?></td><td><?= $number($report['average']) ?></td></tr>
    </tbody>
</table>
<p class="legend">Rata-rata keseluruhan memberi bobot yang sama kepada lima aspek. Predikat mengikuti skor bulat terdekat.</p>

<h2 class="section">Presensi Pengajian</h2>
<?= $this->render('_presensi', ['totals' => $report['presensi'], 'tableClass' => 'summary']) ?>

<h2 class="section">Catatan Perkembangan dari Muballigh</h2>
<div class="notes"><?= nl2br(Html::encode($note->catatan ?? '—')) ?></div>

<table class="signatures">
    <tbody>
        <tr><td>Orang Tua/Wali</td><td>Muballigh/Pengajar</td><td>Ketua PPG</td></tr>
        <tr class="room"><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>
        <tr>
            <td><?= Html::encode($note->nama_orang_tua ?? '(................................)') ?></td>
            <td><?= Html::encode($report['muballigh'] ?? $report['wali'] ?? '(................................)') ?></td>
            <td><?= Html::encode($note->nama_ketua_ppg ?? '(................................)') ?></td>
        </tr>
    </tbody>
</table>
