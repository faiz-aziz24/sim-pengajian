<?php

use backend\assets\TablerAsset;
use backend\models\AdminMaster;
use common\models\OperatorRoles;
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
$isPpgOperator = in_array('PPG', $roleTypes, true);
$assignedPpg = !$guest && !$isSuperadmin && !$isPpgOperator && PpgAksesKelas::hasAssignment();
$scopes = [];
foreach ($assignments as $assignment) {
    $scopes[$assignment->scopeKey()] ??= $assignment;
}
$controller = Yii::$app->controller->id;
$route = Yii::$app->controller->route;
$entity = Yii::$app->controller->actionParams['entity'] ?? 'daerah';

$allows = static fn (array $allowed): bool => $isSuperadmin || (bool) array_intersect($roleTypes, $allowed);
$kasMudaMudi = Yii::$app->request->get('kas') === 'MUDA_MUDI';
$musyawarahMudaMudi = $controller === 'sekretaris' && Yii::$app->request->get('agenda') === 'MUDA_MUDI';
$canSeePenerobos = $allows(OperatorRoles::ATTENDANCE_ROLES);
$sekretarisMdLinks = ['Musyawarah' => [['sekretaris/index', 'agenda' => 'MUDA_MUDI'], $musyawarahMudaMudi]];
if ($allows(['SEKRETARIS_MUDA_MUDI'])) {
    $sekretarisMdLinks['Presensi'] = [['presensi/index'], $controller === 'presensi' && !$canSeePenerobos];
}
$ppgLinks = [
    'Kurikulum & Evaluasi' => [['ppg/index'], $controller === 'ppg'],
    'Kelas' => [['ppg-operasional/index'], in_array($controller, ['ppg-operasional', 'ppg-laporan'], true)],
];
$accountLinks = [
    'Privasi Saya' => [['site/privacy'], $route === 'site/privacy'],
    'Tagihan Saya' => [['program-infaq/saya'], in_array($route, ['program-infaq/saya', 'program-infaq/tagihan-saya'], true)],
    'QR Saya' => [['site/qr-saya'], $route === 'site/qr-saya'],
    'Capaian Mengaji' => [['kurikulum/index'], $controller === 'kurikulum'],
];
if ($assignedPpg) {
    $accountLinks['Kelas Ampuan'] = $ppgLinks['Kelas'];
}

$nav = [
    ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'visible' => !$guest,
        'link' => ['dashboard/index'], 'active' => $controller === 'dashboard'],
    ['label' => 'Jamaah', 'icon' => 'users', 'visible' => !$isSuperadmin && $allows(['KYAI']),
        'link' => ['jamaah/index'], 'active' => $controller === 'jamaah'],
    ['label' => 'Akun Saya', 'icon' => 'user-circle', 'visible' => !$guest, 'children' => $accountLinks],
    ['label' => 'Sekretaris', 'icon' => 'notebook', 'visible' => $allows(['SEKRETARIS']),
        'link' => ['sekretaris/index'], 'active' => $controller === 'sekretaris' && !$musyawarahMudaMudi],
    ['label' => 'Sekretaris MD', 'icon' => 'users-group', 'visible' => $allows(['SEKRETARIS_MUDA_MUDI', 'KETUA_MUDA_MUDI']),
        'children' => $sekretarisMdLinks],
    ['label' => 'PPG', 'icon' => 'school', 'visible' => $isPpgOperator, 'children' => $ppgLinks],
    ['label' => 'Penerobos', 'icon' => 'calendar-check', 'visible' => $canSeePenerobos, 'children' => [
        'Presensi' => [['presensi/index'], $controller === 'presensi'],
    ]],
    ['label' => 'Bendahara', 'icon' => 'cash', 'visible' => $allows(['BENDAHARA']), 'children' => [
        'Catat Sodaqoh' => [['keuangan/sodaqoh'], !$kasMudaMudi
            && (str_starts_with($route, 'keuangan/sodaqoh') || $route === 'keuangan/penyaluran')],
        'Pengeluaran Kas' => [['keuangan/pengeluaran'], !$kasMudaMudi && str_starts_with($route, 'keuangan/pengeluaran')],
        'Alokasi ke Muda-Mudi' => [['keuangan/alokasi'], !$kasMudaMudi && str_starts_with($route, 'keuangan/alokasi')],
        'Program Infaq' => [['program-infaq/index'], in_array($route, [
            'program-infaq/index', 'program-infaq/form', 'program-infaq/view', 'program-infaq/kelompok', 'program-infaq/bayar',
        ], true)],
        'Infaq Pengajian' => [['program-infaq/pengajian'], !$kasMudaMudi
            && in_array($route, ['program-infaq/pengajian', 'program-infaq/sesi'], true)],
    ]],
    ['label' => 'Bendahara MD', 'icon' => 'wallet', 'visible' => $allows(['BENDAHARA_MUDA_MUDI']), 'children' => [
        'Kas' => [['program-infaq/pengajian', 'kas' => 'MUDA_MUDI'],
            $kasMudaMudi && in_array($controller, ['keuangan', 'program-infaq'], true)],
    ]],
    ['label' => 'PNKB', 'icon' => 'users', 'visible' => $allows(['PNKB']),
        'link' => ['taaruf/index'], 'active' => $controller === 'taaruf'],
    ['label' => 'Laporan', 'icon' => 'file-export', 'visible' => $allows(['SEKRETARIS', 'PPG', ...OperatorRoles::ATTENDANCE_ROLES, 'BENDAHARA']),
        'link' => ['laporan/index'], 'active' => $controller === 'laporan'],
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
                <?php foreach ($nav as $item):
                    if (!$item['visible']) {
                        continue;
                    }
                    $label = Html::tag('i', '', ['class' => 'ti ti-' . $item['icon'], 'aria-hidden' => 'true'])
                        . ' ' . Html::encode($item['label']);
                    if (isset($item['children'])):
                        $active = in_array(true, array_column($item['children'], 1), true);
                        ?>
                        <details class="app-nav-group" <?= $active ? 'open' : '' ?>>
                            <summary class="app-nav-link<?= $active ? ' active' : '' ?>">
                                <?= $label ?>
                                <i class="ti ti-chevron-down app-nav-chevron" aria-hidden="true"></i>
                            </summary>
                            <div class="app-nav-children">
                                <?php foreach ($item['children'] as $childLabel => [$link, $childActive]): ?>
                                    <?= Html::a(Html::encode($childLabel), $link, [
                                        'class' => 'app-nav-link' . ($childActive ? ' active' : ''),
                                        'aria-current' => $childActive ? 'page' : null,
                                    ]) ?>
                                <?php endforeach ?>
                            </div>
                        </details>
                    <?php else: ?>
                        <?= Html::a($label, $item['link'], [
                            'class' => 'app-nav-link' . ($item['active'] ? ' active' : ''),
                            'aria-current' => $item['active'] ? 'page' : null,
                        ]) ?>
                    <?php endif ?>
                <?php endforeach ?>
                <?php if ($isGlobalAdmin):
                    $adminActive = $controller === 'admin' || in_array(true, array_column($ppgLinks, 1), true);
                    ?>
                    <details class="app-nav-group" <?= $adminActive ? 'open' : '' ?>>
                        <summary class="app-nav-link<?= $adminActive ? ' active' : '' ?>">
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
                            <?php foreach (['Kurikulum & Evaluasi PPG' => $ppgLinks['Kurikulum & Evaluasi'], 'Kelas PPG' => $ppgLinks['Kelas']] as $label => [$link, $active]): ?>
                                <?= Html::a(Html::encode($label), $link, [
                                    'class' => 'app-nav-link' . ($active ? ' active' : ''),
                                    'aria-current' => $active ? 'page' : null,
                                ]) ?>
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
                            [OperatorRoles::class, 'typeLabel'], $roleTypes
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
