<?php

use backend\assets\TerritoryFormAsset;
use common\services\TaarufService;
use yii\helpers\{Html, Url};

$this->title = "Ta'aruf · Rekomendasi Privat";
TerritoryFormAsset::register($this);
$this->registerJsFile(Url::base() . '/js/taaruf-calon.js?v=2', ['depends' => [TerritoryFormAsset::class]]);
$this->registerCss('
    #taaruf-rekomendasi .select2-selection--single { height: auto; min-height: 2.25rem; }
    #taaruf-rekomendasi .select2-selection__rendered { white-space: normal; overflow-wrap: anywhere; line-height: 1.4; padding-block: .42rem; }
    #taaruf-rekomendasi .select2-selection__arrow { min-height: 2.1rem; }
');
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken());
?>
<div class="alert alert-warning">Akses terbatas. Hanya calon dewasa dengan persetujuan, foto profil aktif, dan kriteria pribadi lengkap yang ditampilkan. Skor bukan penentu kelayakan menikah, dan nominal shodaqoh tidak ditampilkan. Data dan proses tidak boleh dipublikasikan.</div>
<div class="row row-cards">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Buat Rekomendasi dengan Persetujuan</h3></div>
            <?= Html::beginForm(['taaruf/create'], 'post', ['id' => 'taaruf-rekomendasi']) ?>
            <div class="card-body">
                <p class="text-secondary">Pilih salah satu calon. Pasangan yang memenuhi kriteria kedua pihak akan muncul di bagian atas.</p>
                <?php foreach ([
                    ['pria_jamaah_id', 'Calon pria', 'L', $male],
                    ['wanita_jamaah_id', 'Calon wanita', 'P', $female],
                ] as [$field, $label, $gender, $candidates]):
                    $choices = [];
                    foreach ($candidates as $candidate) {
                        $choices[$candidate['id']] = TaarufService::optionLabel($candidate);
                    }
                    ?>
                    <div class="mb-3">
                        <?= Html::label($label, $field, ['class' => 'form-label required']) ?>
                        <?= Html::dropDownList($field, null, $choices, [
                            'id' => $field, 'class' => 'form-select', 'prompt' => 'Pilih ' . strtolower($label), 'required' => true,
                            'data-taaruf-calon' => Url::to(['taaruf/candidate-options', 'gender' => $gender]),
                        ]) ?>
                    </div>
                <?php endforeach ?>
                <?= Html::submitButton('Buat Rekomendasi', ['class' => 'btn btn-primary']) ?>
            </div>
            <?= Html::endForm() ?>
        </div>
</div><div class="col-lg-7"><div class="card mb-3"><div class="card-header"><h3 class="card-title">Skor Kandidat (35% Presensi · 35% Capaian Mengaji · 30% Kedisiplinan Shodaqoh)</h3></div><div class="table-responsive"><table class="table card-table"><thead><tr><th>Foto profil</th><th>Nama</th><th>P</th><th>Materi (%)</th><th>S</th><th>Skor</th></tr></thead><tbody><?php foreach(array_merge($male,$female) as $r): ?><tr><td><?php $foto = ['foto-jamaah/lihat', 'id' => $r['foto_id']]; ?>
<?= Html::a(Html::img(Url::to($foto), ['class' => 'taaruf-photo rounded', 'alt' => 'Foto profil ' . $r['nama_lengkap'], 'loading' => 'lazy']), $foto, ['target' => '_blank', 'rel' => 'noopener']) ?></td><td><?= Html::encode($r['nama_lengkap']) ?></td><td><?= $r['score_presensi'] ?></td><td><?= $r['score_materi'] ?></td><td><?= $r['score_shodaqoh'] ?></td><td><strong><?= $r['composite_score'] ?></strong></td></tr><?php endforeach ?></tbody></table></div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Timeline Proses Rahasia</h3></div><div class="table-responsive"><table class="table card-table"><thead><tr><th>Pasangan</th><th>Status</th><th>Kelola</th></tr></thead><tbody><?php foreach($cases as $c): ?><tr><td><?= Html::encode(($c->priaJamaah->nama_lengkap??'-').' / '.($c->wanitaJamaah->nama_lengkap??'-')) ?></td><td><?= Html::encode($c->status_proses) ?></td><td><form method="post" action="<?= Url::to(['taaruf/status','id'=>$c->id]) ?>"><?= $csrf ?><select name="status_proses" class="form-select form-select-sm mb-1"><?php foreach(['PENGAJUAN','PROSES_TAARUF','DISETUJUI','BATAL'] as $s): ?><option value="<?= $s ?>" <?= $s===$c->status_proses?'selected':'' ?>><?= $s ?></option><?php endforeach ?></select><select name="pihak_pengambil_keputusan" class="form-select form-select-sm mb-1"><option value="">Pihak pengambil keputusan (jika final)</option><?php foreach(['PRIA','WANITA','PEMBINA','KELUARGA_PRIA','KELUARGA_WANITA'] as $who): ?><option><?= $who ?></option><?php endforeach ?></select><input name="alasan_keputusan" class="form-control form-control-sm mb-1" placeholder="Alasan keputusan (privat)"><input name="catatan_pembina" class="form-control form-control-sm mb-1" placeholder="Catatan pembina (privat)"><button class="btn btn-sm btn-outline-primary">Perbarui</button></form></td></tr><?php endforeach ?></tbody></table></div></div></div></div>
