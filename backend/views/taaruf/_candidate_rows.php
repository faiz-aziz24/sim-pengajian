<?php

use common\services\TaarufService;
use yii\helpers\{Html, Url};

foreach ($rows as $row):
    $photo = ['foto-jamaah/lihat', 'id' => $row['foto_id']];
    ?>
    <tr>
        <td>
            <div class="d-flex gap-2 align-items-center">
                <?= Html::a(Html::img(Url::to($photo), [
                    'class' => 'taaruf-photo rounded', 'alt' => 'Foto profil ' . $row['nama_lengkap'], 'loading' => 'lazy',
                ]), $photo, ['target' => '_blank', 'rel' => 'noopener']) ?>
                <div>
                    <strong><?= Html::encode($row['nama_lengkap']) ?></strong>
                    <div class="text-secondary small"><?= Html::encode($row['nama_kelompok']) ?> · <?= (int) $row['umur'] ?> tahun</div>
                </div>
            </div>
        </td>
        <td><?= $row['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
        <td><?= Html::encode($row['score_presensi']) ?></td>
        <td><?= Html::encode($row['score_materi']) ?></td>
        <td><?= Html::encode($row['score_shodaqoh']) ?></td>
        <td><strong><?= Html::encode($row['composite_score']) ?></strong></td>
        <td>
            <?php if (isset($row['kriteria_terpenuhi'])): ?>
                <div class="small fw-semibold mb-1"><?= Html::encode(TaarufService::compatibilityLabel((int) $row['kriteria_terpenuhi'])) ?></div>
            <?php endif ?>
            <div class="d-flex flex-wrap gap-1">
                <?= Html::button('Pilih', [
                    'class' => 'btn btn-outline-primary btn-sm', 'data-taaruf-pick' => $row['id'],
                    'data-gender' => $row['jenis_kelamin'], 'data-label' => TaarufService::optionLabel($row),
                ]) ?>
                <?= Html::a('Detail', ['taaruf/candidate-detail', 'id' => $row['id']], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?= Html::a('Riwayat', ['taaruf/candidate-history', 'id' => $row['id']], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            </div>
        </td>
    </tr>
<?php endforeach ?>
