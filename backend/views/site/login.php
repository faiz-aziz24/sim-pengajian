<?php use yii\helpers\Html; use yii\helpers\Url;$this->title='Masuk SIM-Pengajian'; ?>
<form class="card card-md" method="post" action="<?= Url::to(['site/login']) ?>"><div class="card-body"><h2 class="h2 text-center mb-4">Masuk Operator</h2>
<?php if($error): ?><div class="alert alert-danger"><?= Html::encode($error) ?></div><?php endif ?>
<?= Html::hiddenInput(Yii::$app->request->csrfParam,Yii::$app->request->getCsrfToken()) ?>
<div class="mb-3"><label class="form-label">Username</label><input class="form-control" type="text" name="username" autocomplete="username" required maxlength="50"></div>
<div class="mb-3"><label class="form-label">Kata sandi</label><input class="form-control" type="password" name="password" autocomplete="current-password" required></div>
<button class="btn btn-primary w-100" type="submit">Masuk</button></div></form>
