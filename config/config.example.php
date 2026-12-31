<?php
/* Configuración del servidor. Copiar como config.php y completar.
   Lo que cambia el dueño del local (precios, textos, contacto) NO va acá: se edita en el panel. */
return [
    'base_url' => 'http://127.0.0.1:8090',   // sin barra final; puede incluir una subcarpeta
    'debug'    => false,                     // true muestra el detalle de los errores: solo en local
    'timezone' => 'America/Argentina/Ushuaia',

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'fotoexpress',
        'user' => '',
        'pass' => '',
    ],

    'mail' => [
        'driver'     => 'log',               // log: guarda los mails en storage/logs | smtp: los manda
        'host'       => '',
        'port'       => 465,
        'encryption' => 'ssl',               // ssl (465) o tls (587)
        'user'       => '',
        'pass'       => '',
        'from'       => '',                  // casilla del dominio
    ],

    // Cobros con Mercado Pago: datos de la aplicación (ver README). Sin esto, no se puede conectar la cuenta del local.
    'mercadopago' => [
        'client_id'      => '',
        'client_secret'  => '',
        'webhook_secret' => '',              // clave secreta de los avisos (Webhooks)
        'test'           => false,           // true: cuentas y tarjetas de prueba, no se cobra de verdad
        'test_token'     => '',              // solo con test en true: Access Token de la pestaña Prueba, del mismo vendedor que se conecta
    ],

    // Reseñas de Google en el inicio. Sin la clave, la sección no aparece (ver README).
    'google' => [
        'api_key'  => '',
        'place_id' => 'ChIJNXeLXGsjTLwR7wPrOKwT7U4',
    ],
];
