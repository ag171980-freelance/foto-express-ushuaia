<?php /** @var int $status @var string $message @var bool $inPanel */ ?>
<main class="container">
  <div class="empty error-page">
    <div class="print" aria-hidden="true"><?= icon($status === 404 ? 'magnifying-glass' : 'warning') ?></div>
    <h1><?= $status === 404 ? 'No encontramos esa página' : 'No pudimos completar eso' ?></h1>
    <p><?= $status === 404 ? 'Puede que el enlace esté incompleto o que el producto ya no esté a la venta.' : nl2br(e($message)) ?></p>
    <a class="btn btn-primary" href="<?= url($inPanel ? '/admin' : '/') ?>"><?= $inPanel ? 'Volver al panel' : 'Ir al inicio' ?></a>
  </div>
</main>
