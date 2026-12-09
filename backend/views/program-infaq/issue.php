<?php

use common\services\ProgramInfaqService as Infaq;
use yii\helpers\Html;

$this->title = 'Siapkan Tagihan · ' . $group['nama_kelompok'];
?>
<?= Html::a('Kembali ke Program',['program-infaq/view','id'=>$program['id']],['class'=>'btn btn-outline-secondary mb-3']) ?>
<div class="card">
    <?= Html::beginForm(['program-infaq/kelompok','id'=>$program['id'],'kelompok'=>$group['kelompok_id']],'post') ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <h2 class="card-title"><?= Html::encode($program['nama']) ?></h2>
        <p class="text-secondary">Periksa acuan IR terakhir dan lengkapi golongan yang masih kosong sebelum mengesahkan tagihan.</p>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Jamaah</th><th>IR terakhir</th><th>Golongan penghasilan tahunan</th><th>Kategori</th></tr></thead>
                <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?= Html::encode($member['nama_lengkap']) ?></td>
                        <td><?= $member['nominal'] === null ? 'Belum diisi' : 'Rp' . number_format($member['nominal'],0,',','.') ?></td>
                        <td>
                            <?php if ($member['golongan'] !== null): ?>
                                <?= Html::encode(Infaq::GROUPS[$member['golongan']]) ?>
                            <?php elseif ($program['skema'] !== 'SUKARELA'): ?>
                                <?= Html::dropDownList('golongan[' . $member['id'] . ']',null,Infaq::GROUPS,[
                                    'class'=>'form-select','prompt'=>'Pilih golongan','required'=>true,
                                    'aria-label'=>'Golongan ' . $member['nama_lengkap'],
                                ]) ?>
                            <?php else: ?>—<?php endif ?>
                        </td>
                        <td>
                            <?php if ($member['kategori'] !== null): ?>
                                <?= Html::encode(Infaq::CATEGORIES[$member['kategori']]) ?>
                            <?php elseif ($program['skema'] === 'KATEGORI'): ?>
                                <?= Html::dropDownList('kategori[' . $member['id'] . ']','UMUM',Infaq::CATEGORIES,[
                                    'class'=>'form-select','aria-label'=>'Kategori ' . $member['nama_lengkap'],
                                ]) ?>
                            <?php else: ?>—<?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (!$members): ?><tr><td colspan="4" class="text-secondary">Belum ada jamaah aktif.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($members): ?><div class="card-footer"><?= Html::submitButton('Sahkan Tagihan',['class'=>'btn btn-primary']) ?></div><?php endif ?>
    <?= Html::endForm() ?>
</div>
