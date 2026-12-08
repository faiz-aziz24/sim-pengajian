<?php

use backend\assets\TablerAsset;
use backend\models\AdminMaster;
use common\services\PpgAksesKelas;
use common\services\ScopeAccess;
use yii\helpers\{Html, Url};

TablerAsset::register($this);
$guest = Yii::$app->user->isGuest;
$assignments = $guest ? [] : ScopeAccess::assignedRoles(true);
$roles = $assignments ? ScopeAccess::rolesInScope($assignments) : [];
$scope = $roles[0] ?? null;
$roleTypes = array_column($roles, 'role_type');
$isSuperadmin = in_array('SUPERADMIN', $roleTypes, true);
$isGlobalAdmin = $isSuperadmin && $scope->scope_level === 'GLOBAL';
$assignedPpg = !$guest && !$isSuperadmin && !in_array('KURIKULUM', $roleTypes, true) && PpgAksesKelas::hasAssignment();
$scopes = [];
foreach ($assignments as $assignment) {
    $scopes[$assignment->scopeKey()] ??= $assignment;
}
$controller = Yii::$app->controller->id;
$route = Yii::$app->controller->route;
$entity = Yii::$app->controller->actionParams['entity'] ?? 'daerah';

$nav = [
    ['Dashboard', 'dashboard/index', 'layout-dashboard', []],
    ['Jamaah', 'jamaah/index', 'users', ['KYAI']],
    ['Privasi Saya', 'site/privacy', 'shield-lock', []],
    ['QR Saya', 'site/qr-saya', 'qrcode', []],
    ['Sekretaris', 'sekretaris/index', 'notebook', ['SEKRETARIS']],
    ['Capaian Mengaji', 'kurikulum/index', 'book', []],
    ['Kurikulum & Evaluasi PPG', 'ppg/index', 'school', ['KURIKULUM']],
    ['Kelas PPG', 'ppg-operasional/index', 'list-check', ['KURIKULUM']],
    ['Presensi', 'presensi/index', 'calendar-check', ['PRESENSI']],
    ['Keuangan', 'keuangan/index', 'cash', ['KEUANGAN']],
    ["Ta'aruf", 'taaruf/index', 'users', ['PERNIKAHAN_TAARUF']],
    ['Laporan', 'laporan/index', 'file-export', ['SEKRETARIS', 'KURIKULUM', 'PRESENSI', 'KEUANGAN']],
];

$this->beginPage();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= Html::encode($this->title ?: 'SIM-Pengajian') ?></title>
    <?= Html::csrfMetaTags() ?>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<div class="app-shell">
    <aside class="app-sidebar d-print-none">
        <div class="app-sidebar-header">
            <?= Html::a('<i class="ti ti-building-mosque" aria-hidden="true"></i> SIM Pengajian', ['site/index'], ['class' => 'app-brand']) ?>
            <button type="button" class="app-sidebar-toggle" aria-controls="app-sidebar-content" aria-expanded="false">
                <i class="ti ti-menu-2" aria-hidden="true"></i> Menu
            </button>
        </div>
        <div class="app-sidebar-backdrop" aria-hidden="true"></div>
        <div class="app-sidebar-content" id="app-sidebar-content">
            <button type="button" class="app-sidebar-dismiss">
                <i class="ti ti-x" aria-hidden="true"></i> Tutup menu
            </button>
            <nav class="app-nav" aria-label="Navigasi utama">
                <?php foreach ($nav as [$label, $target, $icon, $allowed]):
                    $assignedClassLink = $target === 'ppg-operasional/index' && $assignedPpg;
                    if (!$roles && ($guest || (!in_array($target, ['site/privacy', 'site/qr-saya', 'kurikulum/index'], true) && !$assignedClassLink))) {
                        continue;
                    }
                    if ($allowed && !$isSuperadmin && !$assignedClassLink && !array_intersect($roleTypes, $allowed)) {
                        continue;
                    }
                    if ($target === 'jamaah/index' && $isSuperadmin) {
                        continue;
                    }
                    if ($target === 'keuangan/index'): ?>
                        <details class="app-nav-group" <?= $controller === 'keuangan' ? 'open' : '' ?>>
                            <summary class="app-nav-link<?= $controller === 'keuangan' ? ' active' : '' ?>">
                                <i class="ti ti-cash" aria-hidden="true"></i> Keuangan
                                <i class="ti ti-chevron-down app-nav-chevron" aria-hidden="true"></i>
                            </summary>
                            <div class="app-nav-children">
                                <?php foreach (['sodaqoh' => 'Catat Sodaqoh', 'pengeluaran' => 'Pengeluaran Kas'] as $section => $sectionLabel):
                                    $active = $controller === 'keuangan'
                                        && (str_starts_with($route, "keuangan/$section") || ($section === 'sodaqoh' && $route === 'keuangan/penyaluran'));
                                    ?>
                                    <a class="app-nav-link<?= $active ? ' active' : '' ?>" href="<?= Html::encode(Url::to(['keuangan/' . $section])) ?>"
                                        <?= $active ? 'aria-current="page"' : '' ?>>
                                        <?= Html::encode($sectionLabel) ?>
                                    </a>
                                <?php endforeach ?>
                            </div>
                        </details>
                        <?php continue;
                    endif;
                    $active = $target === $route || ($controller !== 'site' && str_starts_with($target, $controller . '/'));
                    ?>
                    <a class="app-nav-link<?= $active ? ' active' : '' ?>" href="<?= Html::encode(Url::to([$target])) ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>>
                        <i class="ti ti-<?= $icon ?>" aria-hidden="true"></i>
                        <?= Html::encode($label) ?>
                    </a>
                <?php endforeach ?>
                <?php if ($isGlobalAdmin): ?>
                    <details class="app-nav-group" <?= $controller === 'admin' ? 'open' : '' ?>>
                        <summary class="app-nav-link<?= $controller === 'admin' ? ' active' : '' ?>">
                            <i class="ti ti-settings" aria-hidden="true"></i>
                            Master Admin
                            <i class="ti ti-chevron-down app-nav-chevron" aria-hidden="true"></i>
                        </summary>
                        <div class="app-nav-children">
                            <?php foreach (AdminMaster::DEFINITIONS as $key => $definition):
                                $active = $controller === 'admin' && $entity === $key;
                                ?>
                                <a class="app-nav-link<?= $active ? ' active' : '' ?>"
                                    href="<?= Html::encode(Url::to(['admin/index', 'entity' => $key])) ?>"
                                    <?= $active ? 'aria-current="page"' : '' ?>>
                                    <?= Html::encode($definition['label']) ?>
                                </a>
                            <?php endforeach ?>
                        </div>
                    </details>
                <?php elseif (in_array('KYAI', $roleTypes, true)):
                    $active = $controller === 'admin' && ($entity === 'role' || $route === 'admin/role-jamaah');
                    ?>
                    <a class="app-nav-link<?= $active ? ' active' : '' ?>" href="<?= Html::encode(Url::to(['admin/index', 'entity' => 'role'])) ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>>
                        <i class="ti ti-settings" aria-hidden="true"></i> Peran Operator
                    </a>
                <?php endif ?>
            </nav>
            <?php if (!$guest): ?>
                <div class="app-sidebar-account">
                    <div class="app-account-name"><?= Html::encode(Yii::$app->user->identity->nama_lengkap) ?></div>
                    <?php if (count($scopes) > 1): ?>
                        <?= Html::beginForm(['site/switch-role'], 'post', ['class' => 'mb-2']) ?>
                        <label for="active-scope" class="app-role-label">Cakupan aktif</label>
                        <select id="active-scope" name="role_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach ($scopes as $key => $assignment): ?>
                                <option value="<?= (int) $assignment->id ?>" <?= $scope->scopeKey() === $key ? 'selected' : '' ?>>
                                    <?= Html::encode($assignment->scopeLabel()) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                        <?= Html::endForm() ?>
                    <?php elseif ($scope): ?>
                        <div class="app-role-label">Cakupan</div>
                        <div class="mb-2"><?= Html::encode($scope->scopeLabel()) ?></div>
                    <?php endif ?>
                    <?php if ($roles): ?>
                        <div class="app-role-label">Peran</div>
                        <div class="mb-2"><?= Html::encode(implode(', ', array_map(
                            static fn ($type) => ucwords(strtolower(str_replace('_', ' ', $type))), $roleTypes
                        ))) ?></div>
                    <?php endif ?>
                    <?= Html::beginForm(['site/logout'], 'post') ?>
                    <button class="app-nav-link app-logout" type="submit">
                        <i class="ti ti-logout" aria-hidden="true"></i> Keluar
                    </button>
                    <?= Html::endForm() ?>
                </div>
            <?php endif ?>
        </div>
    </aside>
    <main class="app-main">
        <div class="container-xl">
            <div class="page-header mb-4">
                <h1 class="page-title"><?= Html::encode($this->title ?: 'SIM-Pengajian') ?></h1>
            </div>
            <?php foreach (['success', 'danger', 'warning'] as $type): ?>
                <?php if (Yii::$app->session->hasFlash($type)): ?>
                    <div class="alert alert-<?= $type ?>" role="alert"><?= Html::encode(Yii::$app->session->getFlash($type)) ?></div>
                <?php endif ?>
            <?php endforeach ?>
            <?= $content ?>
        </div>
    </main>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
