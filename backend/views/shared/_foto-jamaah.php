<?php

use yii\helpers\{Html, Url};

$photos = $account->riwayatFoto;
?>
<section class="card mb-3">
    <div class="card-header"><h2 class="card-title">Riwayat Foto Profil</h2></div>
    <div class="card-body">
        <?php if (!$photos): ?>
            <p class="text-secondary mb-0">Belum ada foto profil.</p>
        <?php else: ?>
            <ul class="d-flex flex-wrap gap-4 list-unstyled mb-0">
                <?php foreach ($photos as $photo):
                    $route = ['foto-jamaah/lihat', 'id' => $photo->id];
                    $active = $photo->nama_berkas === $account->foto_profil;
                    ?>
                    <li>
                        <?= Html::a(Html::img(Url::to($route), [
                            'class' => 'jamaah-photo rounded', 'alt' => ($active ? 'Foto profil aktif' : 'Foto profil') . ' ' . $account->nama_lengkap,
                            'loading' => 'lazy',
                        ]), $route, ['target' => '_blank', 'rel' => 'noopener']) ?>
                        <div class="text-secondary mt-1"><?= Html::encode(Yii::$app->formatter->asDatetime($photo->diunggah_at, 'medium')) ?></div>
                        <?php if ($active): ?><span class="badge bg-blue-lt">Foto aktif</span><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </div>
</section>
