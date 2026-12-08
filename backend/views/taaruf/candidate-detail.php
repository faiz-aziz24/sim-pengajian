<?php

use yii\helpers\Html;

$this->title = 'Detail Calon Ta’aruf';
$group = $person->kelompok;
$fields = [
    'Jenis kelamin' => $person->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
    'Tanggal lahir' => $person->tanggal_lahir,
    'Usia' => $candidate['umur'] . ' tahun',
    'Status pernikahan' => 'Belum menikah',
    'Wilayah' => implode(' · ', array_filter([$group?->nama_kelompok, $group?->desa?->nama_desa, $group?->desa?->daerah?->nama_daerah])),
];
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?= Html::a('Kembali ke Daftar Calon', ['taaruf/index'], ['class' => 'btn btn-outline-secondary']) ?>
    <?= Html::a('Riwayat Ta’aruf', ['taaruf/candidate-history', 'id' => $person->id], ['class' => 'btn btn-outline-primary']) ?>
</div>
<section class="card mb-3">
    <div class="card-header"><h2 class="card-title"><?= Html::encode($person->nama_lengkap) ?></h2></div>
    <div class="card-body d-flex flex-wrap gap-3 align-items-start">
        <?= Html::img(['foto-jamaah/lihat', 'id' => $candidate['foto_id']], [
            'alt' => 'Foto profil ' . $person->nama_lengkap, 'class' => 'avatar avatar-xl',
        ]) ?>
        <dl class="mb-0">
            <?php foreach ($fields as $label => $value): ?>
                <dt><?= Html::encode($label) ?></dt><dd><?= Html::encode($value ?: '—') ?></dd>
            <?php endforeach ?>
        </dl>
    </div>
</section>
<section class="card">
    <div class="card-header"><h2 class="card-title">Anggota Keluarga</h2></div>
    <div class="table-responsive">
        <table class="table card-table">
            <thead><tr><th>Nama</th><th>Hubungan dalam KK</th></tr></thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                    <tr><td><?= Html::encode($member->nama_lengkap) ?></td><td><?= Html::encode(ucwords(strtolower(str_replace('_', ' ', $member->hubungan_keluarga ?? '—')))) ?></td></tr>
                <?php endforeach ?>
                <?php if (!$members): ?><tr><td colspan="2" class="text-secondary">Belum ada anggota keluarga lain yang dapat ditampilkan.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
