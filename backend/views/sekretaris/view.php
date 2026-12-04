<?php use yii\helpers\{Html,Url};$this->title='Musyawarah: '.$m->judul_musyawarah;$approved=$not && $not->status_pengesahan==='APPROVED'; ?>
<div class="d-flex gap-2 mb-3">
    <?= Html::a('Kembali ke Daftar', ['sekretaris/index'], ['class' => 'btn btn-outline-secondary']) ?>
    <?php if ($editable): ?>
        <?= Html::a('Edit Agenda', ['sekretaris/update', 'id' => $m->id], ['class' => 'btn btn-primary']) ?>
    <?php endif ?>
</div>
<?php if ($m->catatan !== null && $m->catatan !== ''): ?>
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Catatan Agenda</h3></div>
        <div class="card-body text-break"><?= nl2br(Html::encode($m->catatan)) ?></div>
    </div>
<?php endif ?>
<div class="row row-cards"><div class="col-lg-7"><div class="card"><div class="card-header"><h3 class="card-title">Pembahasan, Keputusan dan RTL</h3></div><div class="card-body"><div class="mb-3">Status <span class="badge bg-blue-lt"><?= Html::encode($not?$not->status_pengesahan:'BELUM ADA') ?></span> | <?= Html::encode($m->waktu_mulai) ?> | <?= Html::encode($m->lokasi_tempat) ?></div>
<form method="post" action="<?= Url::to(['sekretaris/notulensi','id'=>$m->id]) ?>"><?= Html::hiddenInput(Yii::$app->request->csrfParam,Yii::$app->request->getCsrfToken()) ?>
<?php foreach(['pembahasan'=>'Pembahasan','keputusan'=>'Keputusan','rencana_tindak_lanjut'=>'Rencana Tindak Lanjut'] as $field=>$label): ?><label class="form-label"><?= $label ?></label><textarea class="form-control mb-3" name="<?= $field ?>" rows="5" required <?= $approved?'readonly':'' ?>><?= Html::encode($not ? $not->$field : '') ?></textarea><?php endforeach ?>
<?php if(!$approved): ?><button class="btn btn-primary">Simpan Draf</button><?php endif ?></form>
<?php if($not && !$approved): ?><form method="post" action="<?= Url::to(['sekretaris/approve','id'=>$m->id]) ?>" class="mt-3" onsubmit="return confirm('Sahkan notulensi dan antrekan broadcast keputusan ke peserta?')"><?= Html::hiddenInput(Yii::$app->request->csrfParam,Yii::$app->request->getCsrfToken()) ?><button class="btn btn-success">Sahkan dan Broadcast WA</button></form><?php endif ?>
</div></div></div><div class="col-lg-5"><div class="card"><div class="card-header"><h3 class="card-title">Daftar Peserta</h3></div><div class="card-body"><form method="post" action="<?= Url::to(['sekretaris/invite','id'=>$m->id]) ?>"><?= Html::hiddenInput(Yii::$app->request->csrfParam,Yii::$app->request->getCsrfToken()) ?><button class="btn btn-outline-primary btn-sm mb-3">Antrekan Undangan WA</button></form>
<?php foreach($peserta as $p): ?><div class="d-flex justify-content-between mb-2 align-items-center"><div><?= Html::encode($p->jamaah->nama_lengkap ?? 'Tidak ditemukan') ?><div class="text-secondary small"><?= Html::encode($p->status_kehadiran) ?></div></div><form method="post" action="<?= Url::to(['sekretaris/attendance','id'=>$m->id,'participantId'=>$p->id]) ?>"><?= Html::hiddenInput(Yii::$app->request->csrfParam,Yii::$app->request->getCsrfToken()) ?><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Presensi…</option><?php foreach(['HADIR','IZIN','ALPA'] as $s): ?><option value="<?= $s ?>" <?= $p->status_kehadiran===$s?'selected':'' ?>><?= $s ?></option><?php endforeach ?></select></form></div><?php endforeach ?></div></div></div></div>
