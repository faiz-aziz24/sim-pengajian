<?php

use common\models\PresensiJamaah;
use yii\helpers\Html;

$this->title = ($mudaMudi ? 'Musyawarah Muda-Mudi · ' : 'Musyawarah · ') . $m->judul_musyawarah;
$approved = $not && $not->status_pengesahan === 'APPROVED';
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Daftar', ['sekretaris/index'] + $params, ['class' => 'btn btn-outline-secondary']) ?>
    <?php if ($mudaMudi && $m->status_musyawarah !== 'CANCELLED'): ?>
        <?= Html::a('Presensi', ['sekretaris/scan', 'id' => $m->id] + $params, ['class' => 'btn btn-outline-primary']) ?>
    <?php endif ?>
    <?php if ($editable): ?>
        <?= Html::a('Edit Agenda', ['sekretaris/update', 'id' => $m->id] + $params, ['class' => 'btn btn-primary']) ?>
    <?php endif ?>
</div>
<div class="text-secondary mb-3"><?= Html::encode($m->waktu_mulai . ' · ' . $m->lokasi_tempat) ?></div>
<?php if ($m->catatan !== null && $m->catatan !== ''): ?>
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Catatan Agenda</h3></div>
        <div class="card-body text-break"><?= nl2br(Html::encode($m->catatan)) ?></div>
    </div>
<?php endif ?>
<div class="row row-cards">
    <?php if ($canManage): ?>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Pembahasan, Keputusan dan RTL</h3></div>
                <div class="card-body">
                    <div class="mb-3">Status <span class="badge bg-blue-lt"><?= Html::encode($not?->status_pengesahan ?? 'BELUM ADA') ?></span></div>
                    <?= Html::beginForm(['sekretaris/notulensi', 'id' => $m->id] + $params, 'post') ?>
                    <?php foreach (['pembahasan' => 'Pembahasan', 'keputusan' => 'Keputusan', 'rencana_tindak_lanjut' => 'Rencana Tindak Lanjut'] as $field => $label): ?>
                        <?= Html::label($label, $field, ['class' => 'form-label']) ?>
                        <?= Html::textarea($field, $not?->$field, [
                            'id' => $field, 'class' => 'form-control mb-3', 'rows' => 5, 'required' => true, 'readonly' => $approved,
                        ]) ?>
                    <?php endforeach ?>
                    <?php if (!$approved): ?>
                        <?= Html::submitButton('Simpan Draf', ['class' => 'btn btn-primary']) ?>
                    <?php endif ?>
                    <?= Html::endForm() ?>
                    <?php if ($not && !$approved): ?>
                        <?= Html::beginForm(['sekretaris/approve', 'id' => $m->id] + $params, 'post', [
                            'class' => 'mt-3', 'onsubmit' => "return confirm('Sahkan notulensi dan antrekan broadcast keputusan ke peserta?')",
                        ]) ?>
                        <?= Html::submitButton('Sahkan dan Broadcast WA', ['class' => 'btn btn-success']) ?>
                        <?= Html::endForm() ?>
                    <?php endif ?>
                </div>
            </div>
        </div>
    <?php endif ?>
    <div class="<?= $canManage ? 'col-lg-5' : 'col-12' ?>">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Daftar Peserta (<?= count($peserta) ?>)</h3></div>
            <div class="card-body">
                <?php if ($canManage): ?>
                    <?= Html::beginForm(['sekretaris/invite', 'id' => $m->id] + $params, 'post') ?>
                    <?= Html::submitButton('Antrekan Undangan WA', ['class' => 'btn btn-outline-primary btn-sm mb-3']) ?>
                    <?= Html::endForm() ?>
                <?php endif ?>
                <?php foreach ($peserta as $p): ?>
                    <div class="d-flex justify-content-between mb-2 gap-2 align-items-center">
                        <div>
                            <?= Html::encode($p->jamaah?->nama_lengkap ?? 'Tidak ditemukan') ?>
                            <div class="text-secondary small"><?= Html::encode(PresensiJamaah::STATUS_LABELS[$p->status_kehadiran] ?? $p->status_kehadiran) ?></div>
                        </div>
                        <?php if (!$mudaMudi): ?>
                            <?= Html::beginForm(['sekretaris/attendance', 'id' => $m->id, 'participantId' => $p->id], 'post') ?>
                            <?= Html::dropDownList('status', $p->status_kehadiran, ['HADIR' => 'HADIR', 'IZIN' => 'IZIN', 'ALPA' => 'ALPA'], [
                                'class' => 'form-select form-select-sm', 'onchange' => 'this.form.submit()', 'prompt' => 'Presensi…',
                            ]) ?>
                            <?= Html::endForm() ?>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>
