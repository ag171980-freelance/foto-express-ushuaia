<?php
/** @var array $accounts */
use App\Services\AdminRole;
use App\Services\Permission;

// Alcanza con las secciones: el detalle está al abrir la cuenta.
$access = static fn (array $account): string => $account['role'] === AdminRole::Super->value
    ? 'Todo'
    : implode(', ', array_map(static fn ($p) => $p->label(), array_filter(Permission::parse($account['permissions']), static fn ($p) => $p->parent() === null)));
?>
<div class="admin-head">
  <div><h1>Cuentas</h1><p class="muted">Quiénes pueden entrar al panel y a qué secciones.</p></div>
  <a class="btn btn-primary" href="<?= url('/admin/cuentas/nueva') ?>"><?= icon('user-plus') ?>Nueva cuenta</a>
</div>

<div class="table-wrap">
  <table class="admin-table is-stack">
    <thead><tr><th>Cuenta</th><th>Rol</th><th>Accesos</th><th>Estado</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($accounts as $account): ?>
        <?php $role = AdminRole::from($account['role']) ?>
        <tr<?= $account['is_active'] ? '' : ' class="is-off"' ?>>
          <td><?php if ($role === AdminRole::Admin): ?><a class="row-link" href="<?= url("/admin/cuentas/{$account['id']}") ?>"><?= e($account['name']) ?></a><?php else: ?><b><?= e($account['name']) ?></b><?php endif ?><small><?= e($account['email']) ?></small></td>
          <td data-label="Rol"><span><?= $role->label() ?></span></td>
          <td data-label="Accesos"><span><?= e($access($account)) ?></span></td>
          <td data-label="Estado"><span><?= $account['is_active'] ? 'Activa' : 'Desactivada' ?></span></td>
          <td class="num"><?php if ($role === AdminRole::Admin): ?>
            <form method="post" action="<?= url("/admin/cuentas/{$account['id']}/activo") ?>"<?= $account['is_active'] ? ' data-confirm="¿Desactivar la cuenta de ' . e($account['name']) . '? Deja de tener acceso en el momento."' : '' ?>>
              <?= csrf_field() ?><input type="hidden" name="activo" value="<?= $account['is_active'] ? '0' : '1' ?>">
              <button class="link-btn" type="submit"><?= $account['is_active'] ? 'Desactivar' : 'Activar' ?></button>
            </form>
          <?php endif ?></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
<p class="muted">El superadmin ve y cambia todo. A cada admin le elegís los accesos al crear la cuenta, y los podés cambiar cuando quieras.</p>
