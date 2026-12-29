<?php /** @var array $message */ ?>
<h1 style="font-size:22px;margin:0 0 12px"><?= e(App\Repositories\ContentRepository::REASONS[$message['reason']]) ?></h1>
<p><b><?= e($message['name']) ?></b><br><?= e($message['email']) ?><?= $message['phone'] ? '<br>' . e($message['phone']) : '' ?><?= $message['order_number'] ? '<br>Pedido: ' . e($message['order_number']) : '' ?></p>
<p><?= nl2br(e($message['body'])) ?></p>
<p style="color:#5b5866">Respondé este mail para contestarle.</p>
