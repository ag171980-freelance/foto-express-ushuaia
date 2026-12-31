<?php /** @var array $messages */ use App\Repositories\ContentRepository; ?>
<h1>Consultas</h1>
<?php if ($messages): ?><div class="admin-messages"><?php endif ?>
<?php foreach ($messages as $m): ?>
  <article class="panel admin-message<?= $m['is_read'] ? ' is-read' : '' ?>">
    <div class="admin-item-head">
      <h2><?= e($m['name']) ?></h2>
      <span class="muted"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></span>
    </div>
    <p class="muted"><?= e(ContentRepository::REASONS[$m['reason']] ?? '') ?><?= $m['order_number'] ? ', pedido ' . e($m['order_number']) : '' ?></p>
    <p><?= nl2br(e($m['body'])) ?></p>
    <div class="admin-actions">
      <a class="btn btn-ghost btn-sm" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Tu consulta a ' . setting('name')) ?>"><?= icon('envelope-simple') ?><?= e($m['email']) ?></a>
      <?php if ($m['phone']): ?><a class="btn btn-ghost btn-sm" href="tel:<?= e(digits($m['phone'])) ?>"><?= icon('phone') ?><?= e($m['phone']) ?></a><?php endif ?>
      <form method="post" action="<?= url("/admin/consultas/{$m['id']}/leida") ?>"><?= csrf_field() ?><button class="link-btn" type="submit"><?= $m['is_read'] ? 'Marcar como no leída' : 'Marcar como leída' ?></button></form>
      <?php if (admin_can(App\Services\Permission::MessagesDelete)): ?><form method="post" action="<?= url("/admin/consultas/{$m['id']}/borrar") ?>" data-confirm="¿Borrar la consulta de <?= e($m['name']) ?>?"><?= csrf_field() ?><button class="link-btn is-danger" type="submit">Borrar</button></form><?php endif ?>
    </div>
  </article>
<?php endforeach ?>
<?php if ($messages): ?></div><?php endif ?>
<?php if (!$messages): ?><p class="panel muted">Todavía no hay consultas.</p><?php endif ?>
