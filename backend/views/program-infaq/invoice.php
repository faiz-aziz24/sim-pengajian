<?php

use yii\helpers\Html;

$this->title = 'Rincian Tagihan';
?>
<?= Html::a('Kembali ke Tagihan Saya',['program-infaq/saya'],['class'=>'btn btn-outline-secondary mb-3']) ?>
<?= $this->render('_invoice',compact('invoice')) ?>
<?= $this->render('_history',compact('history')) ?>
