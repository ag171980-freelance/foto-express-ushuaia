<?php /** @var string $email */ ?>
<main class="auth">
  <div class="auth-main">
    <div class="auth-card">
      <span class="auth-icon"><?= icon('envelope-simple-open') ?></span>
      <div class="auth-head">
        <h1>Revisá tu correo</h1>
        <p class="lead">Si <b><?= e($email) ?></b> tiene una cuenta, te llega un mail con el enlace para crear una contraseña nueva. Vence en una hora.</p>
      </div>
      <p class="muted">Si no lo ves, buscalo en correo no deseado.</p>
      <a class="btn btn-ghost btn-block" href="<?= url('/ingresar') ?>">Volver a ingresar</a>
    </div>
  </div>
  <?= $this->partial('partials/auth-side', ['text' => 'Mirá en qué estado está cada pedido.']) ?>
</main>
