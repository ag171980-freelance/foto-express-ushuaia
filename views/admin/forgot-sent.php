<?php /** @var string $email */ ?>
<div class="panel">
  <span class="auth-icon"><?= icon('envelope-simple-open') ?></span>
  <h1>Revisá tu correo</h1>
  <p>Si <b><?= e($email) ?></b> tiene una cuenta activa en el panel, te llega un mail con el enlace para crear una contraseña nueva. Vence en una hora.</p>
  <p class="muted">Si no lo ves, buscalo en correo no deseado.</p>
  <a class="btn btn-ghost btn-block" href="<?= url('/admin/ingresar') ?>">Volver a ingresar</a>
</div>
