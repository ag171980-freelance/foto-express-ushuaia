<?php /* Aviso de pedidos en pausa. Lo abre assets/js/store-closed.js. */ ?>
<dialog class="closed-modal" id="store-closed" aria-labelledby="closed-title">
  <div class="closed-body">
    <span class="closed-icon"><?= icon('storefront') ?></span>
    <h2 id="closed-title"><?= e(setting('closed_title')) ?></h2>
    <?php if (setting('closed_text') !== ''): ?><p><?= nl2br(e(setting('closed_text'))) ?></p><?php endif ?>
    <div class="closed-actions">
      <button class="btn btn-primary btn-block" type="button" data-close autofocus>Entendido</button>
      <?php if (whatsapp_url()): ?><a class="btn btn-ghost btn-block" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><i class="i-wa" aria-hidden="true"></i>Escribinos por WhatsApp</a><?php endif ?>
    </div>
  </div>
</dialog>
