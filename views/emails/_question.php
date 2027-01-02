<?php
/** Enlace a WhatsApp para consultar por un pedido. @var array $order @var string $question */
$whatsapp = whatsapp_url("Hola, tengo una consulta por el pedido {$order['number']}");
?>
<?php if ($whatsapp): ?><p style="margin:18px 0 0;text-align:center;color:#5b5866"><?= e($question) ?> <a href="<?= e($whatsapp) ?>" style="color:#19171c;font-weight:bold">Escribinos por WhatsApp</a></p><?php endif ?>
