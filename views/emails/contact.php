<?php /** @var array $message */ ?>
<?= $this->partial('emails/_title', ['icon' => 'envelope-simple', 'title' => App\Repositories\ContentRepository::REASONS[$message['reason']]]) ?>
<p><b><?= e($message['name']) ?></b><br><?= e($message['email']) ?><?= $message['phone'] ? '<br>' . e($message['phone']) : '' ?><?= $message['order_number'] ? '<br>Pedido: ' . e($message['order_number']) : '' ?></p>
<p><?= nl2br(e($message['body'])) ?></p>
<p style="color:#5b5866">Respondé este mail para contestarle.</p>
