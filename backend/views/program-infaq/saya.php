<?php

use common\services\ProgramInfaqService as Infaq;
use yii\helpers\Html;

$this->title = 'Tagihan Saya';
$rp = static fn ($amount) => 'Rp' . number_format((int)$amount,0,',','.');
?>
<div class="card mb-3">
    <div class="card-header"><h2 class="card-title">Acuan IR Saya</h2></div>
    <?= Html::beginForm(['program-infaq/ir'],'post') ?>
    <div class="card-body">
        <p class="text-secondary">Data yang berlaku saat tagihan disahkan disimpan sebagai acuan tagihan tersebut.</p>
        <div class="row g-3">
            <div class="col-md-4">
                <?= Html::label('Golongan penghasilan tahunan','golongan',['class'=>'form-label']) ?>
                <?= Html::dropDownList('golongan',$profile['golongan'] ?? null,Infaq::GROUPS,[
                    'id'=>'golongan','class'=>'form-select','required'=>true,'prompt'=>'Pilih golongan',
                ]) ?>
            </div>
            <div class="col-md-4">
                <?= Html::label('Kategori jamaah','kategori',['class'=>'form-label']) ?>
                <?= Html::dropDownList('kategori',$profile['kategori'] ?? 'UMUM',Infaq::CATEGORIES,['id'=>'kategori','class'=>'form-select']) ?>
            </div>
            <div class="col-md-4">
                <?= Html::label('Nominal IR yang ditetapkan per bulan (Rp)','nominal',['class'=>'form-label']) ?>
                <?= Html::input('number','nominal',$profile['nominal'] ?? 0,['id'=>'nominal','class'=>'form-control','required'=>true,'min'=>0,'step'=>1]) ?>
            </div>
        </div>
        <?php if ($profile): ?><p class="text-secondary small mt-2 mb-0">Terakhir berlaku <?= Html::encode($profile['berlaku']) ?></p><?php endif ?>
    </div>
    <div class="card-footer"><?= Html::submitButton('Simpan Acuan IR',['class'=>'btn btn-primary']) ?></div>
    <?= Html::endForm() ?>
</div>
<div class="card table-responsive">
    <div class="card-header"><h2 class="card-title">Daftar Tagihan</h2></div>
    <table class="table card-table">
        <thead><tr><th>Program</th><th>Periode</th><th>Tagihan</th><th>Sudah terbayar</th><th>Bantuan</th><th>Sisa</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $invoice):
            $total = $invoice['pokok'] + $invoice['pembulatan'];
            $paid = $invoice['bayar_pokok'] + $invoice['bayar_bulat']; ?>
            <tr>
                <td><?= Html::encode($invoice['nama']) ?></td><td><?= Html::encode($invoice['periode'] ?? 'Satu kali') ?></td>
                <td><?= $total ? $rp($total) : 'Tanpa tagihan' ?></td><td><?= $rp($paid) ?></td><td><?= $rp($invoice['bantuan']) ?></td>
                <td><?= $rp($total - $paid) ?></td>
                <td><?= Html::a('Detail',['program-infaq/tagihan-saya','id'=>$invoice['id']],['class'=>'btn btn-sm btn-outline-primary']) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$invoices): ?><tr><td colspan="7" class="text-secondary">Belum ada tagihan.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
