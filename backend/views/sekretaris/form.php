<?php

use backend\assets\TerritoryFormAsset;
use common\models\OperatorRoles;
use yii\helpers\{Html, Url};

$this->title = ($agenda->isNewRecord ? 'Tambah' : 'Edit') . ' Agenda Musyawarah' . ($mudaMudi ? ' Muda-Mudi' : '');
TerritoryFormAsset::register($this);
$route = ($agenda->isNewRecord ? ['sekretaris/create'] : ['sekretaris/update', 'id' => $agenda->id]) + $params;
$labels = ['DAERAH' => 'Daerah', 'DESA' => 'Desa', 'KELOMPOK' => 'Kelompok'];
$jenis = [
    'RUTIN_BULANAN' => 'Rutin bulanan',
    'RUTIN_PEKANAN' => 'Rutin pekanan',
    'MUSYAWARAH_5_UNSUR' => 'Musyawarah 5 unsur',
    'MUSYAWARAH_PPG' => 'Musyawarah PPG',
    'INSIDENTAL_PROGRAM' => 'Insidental program',
];
?>
<div class="card admin-form">
    <?= Html::beginForm($route, 'post', ['id' => 'sekretaris-agenda', 'data-territory-form' => !$fixedScope]) ?>
    <?php if (!$mudaMudi): ?>
        <?= Html::hiddenInput('peserta_json', '') ?>
    <?php endif ?>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div><?php endif ?>
        <div class="row g-3">
            <?php if ($fixedScope): ?>
                <?= Html::hiddenInput('tingkat_wilayah', $role->scope_level) ?>
                <div class="col-sm-6">
                    <div class="form-label">Wilayah agenda</div>
                    <div class="form-control-plaintext"><?= Html::encode($role->scopeLabel()) ?></div>
                </div>
            <?php else: ?>
                <div class="col-sm-6">
                    <?= Html::label('Tingkat musyawarah', 'tingkat_wilayah', ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList('tingkat_wilayah', $data['tingkat_wilayah'], array_intersect_key($labels, $levels), [
                        'id' => 'tingkat_wilayah', 'class' => 'form-select', 'required' => true, 'data-territory-scope' => true,
                    ]) ?>
                </div>
                <?= $this->render('/shared/_territory', ['level' => $data['tingkat_wilayah'], 'data' => $data, 'territories' => $territories]) ?>
            <?php endif ?>
            <?php if (!$mudaMudi): ?>
                <div class="col-sm-6">
                    <?= Html::label('Jenis musyawarah', 'jenis_musyawarah', ['class' => 'form-label required']) ?>
                    <?= Html::dropDownList('jenis_musyawarah', $data['jenis_musyawarah'], $jenis, [
                        'id' => 'jenis_musyawarah', 'class' => 'form-select', 'required' => true,
                    ]) ?>
                </div>
            <?php endif ?>
            <div class="col-12">
                <?= Html::label('Judul agenda', 'judul_musyawarah', ['class' => 'form-label required']) ?>
                <?= Html::textInput('judul_musyawarah', $data['judul_musyawarah'], [
                    'id' => 'judul_musyawarah', 'class' => 'form-control', 'required' => true, 'maxlength' => 150,
                ]) ?>
            </div>
            <?php foreach (['waktu_mulai' => 'Mulai', 'waktu_selesai' => 'Selesai'] as $field => $label): ?>
                <div class="col-sm-6">
                    <?= Html::label($label, $field, ['class' => 'form-label required']) ?>
                    <?= Html::input('datetime-local', $field, str_replace(' ', 'T', substr((string) $data[$field], 0, 19)), [
                        'id' => $field, 'class' => 'form-control', 'required' => true, 'step' => 1,
                    ]) ?>
                </div>
            <?php endforeach ?>
            <div class="col-12">
                <?= Html::label('Lokasi', 'lokasi_tempat', ['class' => 'form-label required']) ?>
                <?= Html::textInput('lokasi_tempat', $data['lokasi_tempat'], [
                    'id' => 'lokasi_tempat', 'class' => 'form-control', 'required' => true, 'maxlength' => 150,
                ]) ?>
            </div>
            <div class="col-12">
                <?= Html::label('Catatan (opsional)', 'catatan', ['class' => 'form-label']) ?>
                <?= Html::textarea('catatan', $data['catatan'], ['id' => 'catatan', 'class' => 'form-control', 'rows' => 3]) ?>
            </div>
            <?php if ($mudaMudi): ?>
                <div class="col-12">
                    <h2 class="h4 mb-2">Peserta otomatis</h2>
                    <?php if ($fixedScope): ?>
                        <p class="text-secondary mb-0"><?= Html::encode(match ($role->scope_level) {
                            'KELOMPOK' => 'Semua peserta kelas PPG aktif jenjang Praremaja sampai Pra Nikah di kelompok ini.',
                            'DESA' => 'Ketua, Sekretaris, dan Bendahara Muda-Mudi Desa beserta pengurus kelompok di bawahnya.',
                            'DAERAH' => 'Ketua, Sekretaris, dan Bendahara Muda-Mudi Daerah beserta pengurus desa dan kelompok di bawahnya.',
                        }) ?></p>
                    <?php else: ?>
                        <p class="text-secondary mb-0">Kelompok mengundang peserta kelas PPG aktif dari Praremaja sampai Pra Nikah. Desa dan Daerah mengundang pengurus Muda-Mudi di tingkatnya beserta pengurus wilayah di bawahnya.</p>
                    <?php endif ?>
                </div>
            <?php else: ?>
                <div class="col-12">
                    <?= Html::label('Peran operator', 'peran-peserta', ['class' => 'form-label']) ?>
                    <?= Html::dropDownList('role_types[]', $selectedRoles, array_combine(
                        OperatorRoles::ROLE_TYPES, array_map([OperatorRoles::class, 'typeLabel'], OperatorRoles::ROLE_TYPES)
                    ), [
                        'id' => 'peran-peserta', 'class' => 'form-select', 'multiple' => true,
                        'data-participant-roles' => true, 'aria-describedby' => 'peran-peserta-hint',
                    ]) ?>
                    <div id="peran-peserta-hint" class="form-hint">Boleh memilih beberapa peran. Kosongkan untuk mencari semua operator di wilayah agenda.</div>
                </div>
                <div class="col-12">
                    <?= Html::label('Peserta', 'peserta_ids', ['class' => 'form-label']) ?>
                    <?= Html::dropDownList('peserta_ids[]', array_keys($selected), $selected, [
                        'id' => 'peserta_ids', 'class' => 'form-select', 'multiple' => true,
                        'data-source' => Url::to(['sekretaris/participants']), 'aria-describedby' => 'peserta-hint',
                    ]) ?>
                    <div id="peserta-hint" class="form-hint" role="status" data-directory-hint>Lengkapi wilayah untuk mencari operator.</div>
                </div>
            <?php endif ?>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <?= Html::submitButton('Simpan Agenda', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Kembali ke Daftar', ['sekretaris/index'] + $params, ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
