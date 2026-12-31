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
        <div class="field" id="pay-email" hidden>
          <label for="f-pay-email">Tu correo</label>
          <input class="input" id="f-pay-email" name="email" type="email" autocomplete="email" inputmode="email" aria-describedby="pay-email-help">
          <span class="field-help" id="pay-email-help">Mercado Pago lo pide para hacer el pago.</span>
          <span class="field-error" hidden></span>
        </div>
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
