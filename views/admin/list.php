<?php
/** @var string $list @var array $definition @var array $rows @var int $total @var array $counts @var string $selected */
$show = static function (string $key, mixed $value) use ($definition): string {
    $field = $definition['fields'][$key];
    return match (true) {
        $field['type'] === 'bool' => $value ? 'Sí' : 'No',
        $field['type'] === 'percent' => "$value%",
        $field['type'] === 'date' => $value ? date('d/m/Y', strtotime($value)) : 'No vence',
        $field['type'] === 'select' => e($field['options'][$value] ?? ''),
        !empty($field['money']) => money((int) $value),
        default => e(mb_strimwidth((string) $value, 0, 90, '...')),
    };
};
?>
<div class="admin-head">
  <div><h1><?= e($definition['title']) ?></h1><p class="muted"><?= e($definition['lead']) ?></p></div>
  <a class="btn btn-primary" href="<?= url("/admin/lista/$list/nuevo" . ($selected !== '' ? "?filtro=$selected" : '')) ?>"><?= icon('plus') ?><?= e($definition['new']) ?></a>
</div>
<?php if (isset($definition['filter'])): ?>
  <nav class="admin-tabs" aria-label="Filtrar por <?= e(mb_strtolower($definition['fields'][$definition['filter']]['label'])) ?>">
    <a href="<?= url("/admin/lista/$list") ?>"<?= $selected === '' ? ' aria-current="page"' : '' ?>>Todas <span><?= $total ?></span></a>
    <?php foreach ($definition['fields'][$definition['filter']]['options'] as $value => $label): ?>
      <a href="<?= url("/admin/lista/$list?filtro=$value") ?>"<?= $value === $selected ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span><?= $counts[$value] ?? 0 ?></span></a>
    <?php endforeach ?>
  </nav>
<?php endif ?>

<?php if ($rows): ?>
  <div class="table-wrap">
    <table class="admin-table is-stack">
      <thead><tr><?php foreach ($definition['columns'] as $key): ?><th><?= e($definition['fields'][$key]['label']) ?></th><?php endforeach ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr<?= ($row['is_active'] ?? 1) ? '' : ' class="is-off"' ?>>
            <?php foreach ($definition['columns'] as $i => $key): ?>
              <td<?= $i ? ' data-label="' . e($definition['fields'][$key]['label']) . '"' : '' ?>><?= $i === 0 ? '<a class="row-link" href="' . url("/admin/lista/$list/{$row['id']}") . '">' . $show($key, $row[$key]) . '</a>' : $show($key, $row[$key]) ?></td>
            <?php endforeach ?>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <p class="panel muted"><?= $selected === '' ? 'Todavía no hay nada cargado.' : 'No hay nada cargado en este tema.' ?></p>
<?php endif ?>
