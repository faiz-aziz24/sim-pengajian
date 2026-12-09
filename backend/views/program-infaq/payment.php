<?php

use common\services\ProgramInfaqService as Infaq;
use yii\helpers\Html;

$this->title = 'Pembayaran Infaq · ' . $invoice['nama_lengkap'];
?>
<?= Html::a('Kembali ke Kelompok',['program-infaq/kelompok','id'=>$invoice['program_id'],'kelompok'=>$invoice['kelompok_id']],['class'=>'btn btn-outline-secondary mb-3']) ?>
<?= $this->render('_invoice',compact('invoice')) ?>
<div class="card mb-3">
    <div class="card-header"><h2 class="card-title">Catat Pembayaran</h2></div>
    <?= Html::beginForm(['program-infaq/bayar','id'=>$invoice['id']],'post') ?>
    <?= Html::hiddenInput('referensi',$data['referensi'] ?? bin2hex(random_bytes(20))) ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <p>Saldo bantuan program di Kelompok ini <strong>Rp<?= number_format($assistance,0,',','.') ?></strong></p>
        <div class="row g-3">
            <div class="col-md-4">
                <?= Html::label('Jenis','jenis',['class'=>'form-label']) ?>
                <?= Html::dropDownList('jenis',$data['jenis'] ?? 'BAYAR',Infaq::PAYMENT_TYPES,['id'=>'jenis','class'=>'form-select']) ?>
            </div>
            <div class="col-md-4">
                <?= Html::label('Nominal (Rp)','nominal',['class'=>'form-label']) ?>
                <?= Html::input('number','nominal',$data['nominal'] ?? '',['id'=>'nominal','class'=>'form-control','min'=>1,'step'=>1,'required'=>true]) ?>
            </div>
            <div class="col-md-4">
                <?= Html::label('Tambahan bantuan jamaah (Rp)','tambahan_bantuan',['class'=>'form-label']) ?>
                <?= Html::input('number','tambahan_bantuan',$data['tambahan_bantuan'] ?? '',[
                    'id'=>'tambahan_bantuan','class'=>'form-control','min'=>0,'step'=>1,
                ]) ?>
                <div class="form-hint">Opsional saat membayar tagihan sendiri.</div>
            </div>
        </div>
    </div>
    <div class="card-footer"><?= Html::submitButton('Simpan Pembayaran',['class'=>'btn btn-primary']) ?></div>
    <?= Html::endForm() ?>
</div>
<?= $this->render('_history',compact('history')) ?>
