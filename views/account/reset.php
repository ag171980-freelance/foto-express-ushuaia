<?php /** @var bool $isValid @var array $errors */ ?>
<main class="auth">
  <div class="auth-main">
    <?php if ($isValid): ?>
      <form class="auth-card" method="post">
        <?= csrf_field() ?>
        <div class="auth-head"><h1>Creá una contraseña nueva</h1></div>
        <?= $this->partial('partials/password-field', ['label' => 'Contraseña nueva', 'autocomplete' => 'new-password', 'error' => $errors['password'] ?? '', 'help' => 'Al menos 8 caracteres.']) ?>
        <button class="btn btn-primary btn-block" type="submit">Guardar e ingresar</button>
      </form>
    <?php else: ?>
      <div class="auth-card">
        <div class="auth-head">
          <h1>El enlace venció</h1>
          <p class="lead">Sirve una sola vez y dura una hora. Pedí otro y te lo mandamos.</p>
        </div>
        <a class="btn btn-primary btn-block" href="<?= url('/recuperar') ?>">Pedir otro enlace</a>
      </div>
    <?php endif ?>
  </div>
  <?= $this->partial('partials/auth-side', ['text' => 'Mirá en qué estado está cada pedido.']) ?>
</main>
