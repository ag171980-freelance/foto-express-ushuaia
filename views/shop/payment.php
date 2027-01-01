<main class="container">
  <div class="checkout-top">
    <?= $this->partial('partials/steps', ['active' => 2]) ?>
    <h1 class="h-section">Forma de pago</h1>
  </div>
  <div class="co-grid">
    <form id="pay-form" novalidate>
      <section class="co-section" aria-labelledby="h-pay">
        <h2 id="h-pay" class="sr-only">Elegí cómo pagar</h2>
        <fieldset class="opt-group" id="pay-options"></fieldset>
        <span class="field-error" id="pay-error" role="alert" hidden></span>
      </section>
      <section class="co-section" aria-labelledby="h-recap">
        <h2 id="h-recap"><?= icon('list-checks') ?>Revisá tu pedido</h2>
        <div class="form-grid two" id="recap"></div>
      </section>
      <div class="co-actions">
        <button class="btn btn-primary btn-block" type="submit" id="confirm-btn">Confirmar pedido</button>
        <a class="link-btn" href="<?= url('/datos') ?>"><?= icon('arrow-left') ?> Volver a tus datos</a>
      </div>
    </form>
    <aside class="co-side"><div class="summary" id="side-summary"></div></aside>
  </div>
</main>
