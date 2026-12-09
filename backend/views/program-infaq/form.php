<?php

use backend\assets\TerritoryFormAsset;
use common\services\ProgramInfaqService as Infaq;
use yii\helpers\Html;
use yii\web\View;

$this->title = 'Buat Program Infaq';
TerritoryFormAsset::register($this);
$labels = ['DAERAH'=>'Daerah','DESA'=>'Desa','KELOMPOK'=>'Kelompok'];
$this->registerJs(<<<'JS'
const program = document.querySelector('#program-infaq-form');
const scheme = program.elements.skema;
const rounding = program.elements.pembulatan;
const refreshProgram = () => {
    for (const region of program.querySelectorAll('[data-program-modes]')) {
        const visible = region.dataset.programModes.split(' ').includes(scheme.value);
        region.hidden = !visible;
        for (const field of region.querySelectorAll('input')) {
            field.disabled = !visible;
        }
    }
    if (scheme.value === 'SUKARELA') rounding.value = '0';
    const roundPos = program.elements.pos_pembulatan_id;
    roundPos.required = rounding.value !== '0';
    roundPos.closest('[data-rounding-pos]').hidden = !roundPos.required;
};
scheme.addEventListener('change', refreshProgram);
rounding.addEventListener('change', refreshProgram);
refreshProgram();
JS, View::POS_END);
?>
<div class="card">
    <?= Html::beginForm(['program-infaq/form'],'post',['id'=>'program-infaq-form','data-territory-form'=>true]) ?>
    <?= Html::hiddenInput('referensi',$data['referensi']) ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <div class="row g-3">
            <div class="col-12">
                <?= Html::label('Nama program','nama',['class'=>'form-label']) ?>
                <?= Html::textInput('nama',$data['nama'] ?? '',['id'=>'nama','class'=>'form-control','required'=>true,'maxlength'=>150]) ?>
            </div>
            <div class="col-md-4">
                <?= Html::label('Tingkat program','tingkat',['class'=>'form-label']) ?>
                <?= Html::dropDownList('tingkat',$data['tingkat'],array_intersect_key($labels,$levels),[
                    'id'=>'tingkat','class'=>'form-select','data-territory-scope'=>true,
                ]) ?>
            </div>
            <?= $this->render('/shared/_territory',['level'=>$data['tingkat'],'data'=>$data,'territories'=>$territories]) ?>
            <div class="col-md-6">
                <?= Html::label('Pos program','pos_infaq_id',['class'=>'form-label']) ?>
                <?= Html::dropDownList('pos_infaq_id',$data['pos_infaq_id'] ?? null,$positions,[
                    'id'=>'pos_infaq_id','class'=>'form-select','prompt'=>'Pilih pos','required'=>true,
                ]) ?>
            </div>
            <div class="col-md-6">
                <?= Html::label('Skema kontribusi','skema',['class'=>'form-label']) ?>
                <?= Html::dropDownList('skema',$data['skema'],Infaq::SCHEMES,['id'=>'skema','class'=>'form-select']) ?>
            </div>
            <div class="col-md-6" data-program-modes="BOBOT TETAP">
                <?= Html::label('Target per Kelompok atau nominal per orang (Rp)','nominal',['class'=>'form-label']) ?>
                <?= Html::input('number','nominal',$data['nominal'] ?? '',['id'=>'nominal','class'=>'form-control','min'=>1,'step'=>1,'required'=>true]) ?>
            </div>
            <?php foreach (['GOLONGAN'=>array_diff_key(Infaq::GROUPS,[0=>true]), 'KATEGORI'=>Infaq::CATEGORIES] as $mode=>$options): ?>
                <?php foreach ($options as $key=>$label): ?>
                    <div class="col-md-4" data-program-modes="<?= Html::encode($mode) ?>">
                        <?= Html::label($label . ' (Rp)','tarif-' . $key,['class'=>'form-label']) ?>
                        <?= Html::input('number','tarif[' . $key . ']',$data['tarif'][$key] ?? '',[
                            'id'=>'tarif-' . $key,'class'=>'form-control','min'=>1,'step'=>1,'required'=>true,
                        ]) ?>
                    </div>
                <?php endforeach ?>
            <?php endforeach ?>
            <div class="col-md-6">
                <?= Html::label('Pembulatan ke atas','pembulatan',['class'=>'form-label']) ?>
                <?= Html::dropDownList('pembulatan',$data['pembulatan'],[0=>'Nominal asli',1000=>'Rp1.000',5000=>'Rp5.000',10000=>'Rp10.000'],[
                    'id'=>'pembulatan','class'=>'form-select',
                ]) ?>
            </div>
            <div class="col-md-6" data-rounding-pos>
                <?= Html::label('Pos kas Kelompok untuk selisih','pos_pembulatan_id',['class'=>'form-label']) ?>
                <?= Html::dropDownList('pos_pembulatan_id',$data['pos_pembulatan_id'] ?? null,$groupPositions,[
                    'id'=>'pos_pembulatan_id','class'=>'form-select','prompt'=>'Pilih pos kas Kelompok',
                ]) ?>
            </div>
            <?php foreach (['mulai'=>['Mulai','date'],'jatuh_tempo'=>['Jatuh tempo (opsional)','date'],
                'periode'=>['Periode rutin (kosongkan untuk satu kali)','month']] as $field=>[$label,$type]): ?>
                <div class="col-md-4">
                    <?= Html::label($label,$field,['class'=>'form-label']) ?>
                    <?= Html::input($type,$field,$data[$field] ?? '',['id'=>$field,'class'=>'form-control','required'=>$field === 'mulai']) ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Program',['class'=>'btn btn-primary']) ?>
        <?= Html::a('Kembali',['program-infaq/index'],['class'=>'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
