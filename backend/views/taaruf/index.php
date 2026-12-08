<?php

use yii\helpers\Html;

$this->title = 'Ta’aruf';
?>
<nav class="nav nav-tabs mb-3" aria-label="Bagian Ta’aruf">
    <?php foreach (['calon' => 'Jamaah Siap Ta’aruf', 'timeline' => 'Timeline Proses Rahasia'] as $key => $label): ?>
        <?= Html::a($label, ['taaruf/index', 'tab' => $key], [
            'class' => 'nav-link' . ($tab === $key ? ' active' : ''),
            'aria-current' => $tab === $key ? 'page' : null,
        ]) ?>
    <?php endforeach ?>
</nav>
<?php if ($tab === 'calon'): ?>
    <?= $this->render('_candidates', compact('male', 'female', 'candidates')) ?>
<?php else: ?>
    <?= $this->render('_timeline', compact('cases', 'pagination')) ?>
<?php endif ?>
