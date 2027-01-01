<?php
/** Recorrido del pedido, como en la página del pedido. @var array $order */
use App\Services\Brand;
use App\Services\EmailImages;
use App\Services\OrderSteps;

$images = app(EmailImages::class);
$accent = (string) setting('accent');
$steps = OrderSteps::for($order);
$line = static fn (?int $phase): string => '<td valign="middle"><div style="height:2px;line-height:2px;font-size:0;background:'
    . ($phase === null ? 'transparent' : ($phase === OrderSteps::TODO ? '#d9d8df' : '#1f9d55')) . '">&nbsp;</div></td>';
$dot = static fn (array $step): string => match ($step['phase']) {
    OrderSteps::DONE => $images->icon($step['icon'], 44, '#1f9d55', '#ffffff'),
    OrderSteps::CURRENT => $images->icon($step['icon'], 44, $accent, Brand::textOn($accent), '#d9d8df'),
    default => $images->icon($step['icon'], 44, '#ffffff', '#8a8796', '', '#bdbcc6'),
};
?>
<!--visual-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;margin-bottom:26px">
  <tr>
    <?php foreach ($steps as $i => $step): ?>
      <td><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <?= $line($i ? $step['phase'] : null) ?>
        <td width="44"><img src="<?= $dot($step) ?>" alt="<?= ['Falta', 'Ahora', 'Hecho'][$step['phase']] ?>:" width="44" height="44" style="display:block;border:0"></td>
        <?= $line($steps[$i + 1]['phase'] ?? null) ?>
      </tr></table></td>
    <?php endforeach ?>
  </tr>
  <tr>
    <?php foreach ($steps as $step): ?>
      <td class="step" align="center" valign="top" style="padding:4px 2px 0;text-align:center;font-size:13px;line-height:1.25;<?= ['color:#5b5866', 'color:#19171c;font-weight:bold', 'color:#19171c'][$step['phase']] ?>"><?= $step['label'] ?></td>
    <?php endforeach ?>
  </tr>
</table>
<!--/visual-->
