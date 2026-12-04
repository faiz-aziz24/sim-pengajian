<?php

use backend\assets\TablerAsset;
use backend\models\AdminMaster;
use common\models\OperatorRoles;
use common\services\ScopeAccess;
use yii\helpers\{Html, Url};

TablerAsset::register($this);
$guest = Yii::$app->user->isGuest;
$role = $guest ? null : ScopeAccess::currentRole();
$roles = $guest ? [] : OperatorRoles::find()->where(['jamaah_id' => Yii::$app->user->id])->all();
$isGlobalAdmin = $role && $role->role_type === 'SUPERADMIN' && $role->scope_level === 'GLOBAL';
$controller = Yii::$app->controller->id;
$route = Yii::$app->controller->route;
$entity = Yii::$app->controller->actionParams['entity'] ?? 'daerah';

$nav = [
    ['Dashboard', 'dashboard/index', 'layout-dashboard'],
    ['Privasi Saya', 'site/privacy', 'shield-lock'],
    ['Sekretaris', 'sekretaris/index', 'notebook'],
    ['Kurikulum', 'kurikulum/index', 'book'],
    ['Presensi', 'presensi/index', 'calendar-check'],
    ['Keuangan', 'keuangan/index', 'cash'],
    ["Ta'aruf", 'taaruf/index', 'users'],
    ['Laporan', 'laporan/index', 'file-export'],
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
                <?php foreach ($nav as [$label, $target, $icon]):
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
                <?php endif ?>
            </nav>
            <?php if (!$guest): ?>
                <div class="app-sidebar-account">
                    <div class="app-account-name"><?= Html::encode(Yii::$app->user->identity->nama_lengkap) ?></div>
                    <?= Html::beginForm(['site/switch-role'], 'post', ['class' => 'mb-2']) ?>
                    <label for="active-role" class="app-role-label">Peran aktif</label>
                    <select id="active-role" name="role_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($roles as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $role->id == $item->id ? 'selected' : '' ?>>
                                <?= Html::encode($item->role_type . ' · ' . $item->scope_level . ($item->scope_level === 'GLOBAL' ? '' : ' #' . ($item->kelompok_id ?: $item->desa_id ?: $item->daerah_id))) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                    <?= Html::endForm() ?>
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
