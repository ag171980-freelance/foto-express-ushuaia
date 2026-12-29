<?php $logo = (string) setting('logo') ?>
<?php if ($logo): ?>
<span class="brand-mark"><img src="<?= asset($logo) ?>" alt="" width="40" height="40"></span>
<?php else: ?>
<span class="brand-mark brand-initials" aria-hidden="true"><?= e(setting('initials')) ?></span>
<?php endif ?>
<span class="brand-name"><?= e(setting('name')) ?></span>
