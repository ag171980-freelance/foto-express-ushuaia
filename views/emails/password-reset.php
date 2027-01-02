<?php /** @var string $link @var ?string $lead */ ?>
<?= $this->partial('emails/_title', ['icon' => 'lock-key', 'title' => 'Creá una contraseña nueva', 'lead' => $lead ?? 'Tocá el botón para elegirla. El enlace vence en una hora.']) ?>
<?= $this->partial('emails/_button', ['href' => $link, 'label' => 'Crear mi contraseña']) ?>
<p style="margin:18px 0 0;font-size:14px;color:#5b5866">Si no lo pediste, no hace falta que hagas nada.</p>
