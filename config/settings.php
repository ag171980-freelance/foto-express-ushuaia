<?php
/* Todo lo que el dueño puede cambiar desde el panel, en Contenido. El panel arma los formularios
   con esta lista: para sumar un dato editable alcanza con agregarlo acá y usarlo con setting('clave').
   Un grupo con 'path' tiene su propia pantalla en el panel. 'headings' pone un subtítulo antes de un campo
   e 'icons' un ícono al lado del nombre.
   Tipos: text, textarea, number, bool, color, email, url, image. */

$field = static fn (string $type, string $label, string|int|bool $default = '', string $help = ''): array
    => compact('type', 'label', 'default', 'help');

return [
    'local' => [
        'title' => 'Datos del local',
        'icon' => 'storefront',
        'headings' => ['whatsapp' => 'Redes sociales'],
        'icons' => [
            'name' => 'storefront', 'initials' => 'text-aa', 'logo' => 'image', 'accent' => 'palette', 'tagline' => 'quotes',
            'address' => 'map-pin', 'city' => 'city', 'hours' => 'clock', 'maps_url' => 'map-trifold',
            'phone' => 'phone', 'email' => 'envelope-simple', 'notify_email' => 'bell', 'legal_name' => 'identification-card', 'notice' => 'megaphone',
            'whatsapp' => 'whatsapp-logo', 'instagram' => 'instagram-logo', 'facebook' => 'facebook-logo',
        ],
        'fields' => [
            'name'         => $field('text', 'Nombre', 'Foto Express Ushuaia'),
            'initials'     => $field('text', 'Iniciales', 'FE', 'Se muestran cuando no hay logo.'),
            'logo'         => $field('image', 'Logo', '', 'Conviene cuadrado, en PNG con fondo transparente.'),
            'accent'       => $field('color', 'Color principal', '#4cc3f0'),
            'tagline'      => $field('text', 'Frase del local', 'Revelado de fotos y ampliaciones en Ushuaia.', 'Aparece al pie de la web.'),
            'address'      => $field('text', 'Dirección', 'Kuanip 715'),
            'city'         => $field('text', 'Ciudad', 'Ushuaia'),
            'hours'        => $field('text', 'Horario', 'Lunes a viernes de 10 a 18', 'Por ejemplo: Lunes a viernes de 10 a 18.'),
            'maps_url'     => $field('url', 'Enlace de Google Maps', 'https://www.google.com/maps/search/?api=1&query=Foto%20Express%20Ushuaia'),
            'phone'        => $field('text', 'Teléfono', '2901 40-3484'),
            'email'        => $field('email', 'Mail para consultas', '', 'Se muestra en la web. Vacío, no aparece.'),
            'notify_email' => $field('email', 'Mail para avisos', '', 'Acá llegan los pedidos y las consultas. No se muestra.'),
            'legal_name'   => $field('text', 'Razón social y CUIT', '', 'Aparece al pie. Vacío, no se muestra.'),
            'notice'       => $field('text', 'Aviso arriba de la web', 'Sitio en preparación: los precios y productos son de ejemplo.', 'Franja fina en todas las páginas. Vacío, no se muestra.'),
            'whatsapp'     => $field('text', 'WhatsApp', '5492901403484', 'Solo números, con país y área: 5492901403484.'),
            'instagram'    => $field('url', 'Instagram', '', 'Enlace completo.'),
            'facebook'     => $field('url', 'Facebook', '', 'Enlace completo.'),
        ],
    ],
    'ventas' => [
        'title' => 'Condiciones de venta',
        'icon' => 'shopping-bag',
        'path' => '/admin/condiciones',
        'fields' => [
            'store_open'     => $field('bool', 'Recibir pedidos', true),
            'closed_title'   => $field('text', 'Aviso de pausa: título', 'Por ahora no recibimos pedidos'),
            'closed_text'    => $field('textarea', 'Aviso de pausa: mensaje', 'Podés recorrer la web y ver los precios. Pronto volvemos a tomar pedidos.'),
            'min_order'      => $field('number', 'Compra mínima en productos ($)', 8000),
            'urgent_enabled' => $field('bool', 'Ofrecer retiro urgente', true),
            'urgent_price'   => $field('number', 'Recargo por urgente ($)', 8000),
            'urgent_time'    => $field('text', 'Tiempo del urgente', '3 hs'),
        ],
    ],
    'pagos' => [
        'title' => 'Métodos de pago',
        'icon' => 'wallet',
        'path' => '/admin/pagos',
        'fields' => [
            'pay_transfer' => $field('bool', 'Aceptar transferencia', true),
            'bank_alias'   => $field('text', 'Alias'),
            'bank_cbu'     => $field('text', 'CBU o CVU'),
            'bank_name'    => $field('text', 'Banco'),
            'bank_holder'  => $field('text', 'Titular'),
            'pay_cash'     => $field('bool', 'Aceptar efectivo al retirar', true),
        ],
    ],
    'inicio' => [
        'title' => 'Página de inicio',
        'icon' => 'house',
        'fields' => [
            'home_title'       => $field('text', 'Título', 'Tus fotos en papel, reveladas en *24 hs*.', 'Lo que va entre *asteriscos* sale resaltado.'),
            'home_lead'        => $field('textarea', 'Texto debajo del título', 'Subilas desde el celular o la compu. Las ajustamos una por una y las retirás en el local o te las llevamos.'),
            'home_image_1'     => $field('image', 'Foto principal 1', 'assets/img/fotos/1027.jpg', 'Vertical.'),
            'home_image_2'     => $field('image', 'Foto principal 2', 'assets/img/fotos/1015.jpg', 'Vertical.'),
            'home_image_3'     => $field('image', 'Foto principal 3', 'assets/img/fotos/1025.jpg', 'Se ve con marco Polaroid.'),
            'trust_title'      => $field('text', 'Dato destacado: título', 'Laboratorio propio'),
            'trust_text'       => $field('text', 'Dato destacado: detalle', 'Papel brillo o mate'),
            'quality_title'    => $field('text', 'Calidad: título', 'Ajustamos cada foto en luz, color y encuadre'),
            'quality_lead'     => $field('text', 'Calidad: texto', 'Una por una, antes de pasar al papel.'),
            'quality_points'   => $field('textarea', 'Calidad: puntos', "Revelado en papel fotográfico, no impresión con tinta.\nBrillo o mate, con o sin borde blanco.\nTe avisamos si una foto no da para el tamaño elegido.", 'Uno por línea.'),
            'quality_image'    => $field('image', 'Calidad: foto', 'assets/img/fotos/1039.jpg', 'Horizontal. Se muestra antes y después del ajuste.'),
        ],
    ],
    'envios' => [
        'title' => 'Página de envíos',
        'icon' => 'truck',
        'fields' => [
            'shipping_title'   => $field('text', 'Título', 'Tus fotos, en tu casa o a la vuelta'),
            'shipping_lead'    => $field('textarea', 'Texto', 'Te las llevamos a domicilio en Ushuaia o las retirás sin cargo en el local.'),
            'shipping_image'   => $field('image', 'Foto', 'assets/img/envios.jpg', 'Cuadrada.'),
            'shipping_other'   => $field('text', 'Otras zonas', '¿Estás en otra ciudad? Escribinos por WhatsApp y vemos cómo mandártelas.'),
            'claims_lead'      => $field('textarea', 'Si algo llega mal: texto', 'Si tu pedido llega dañado, con un defecto o no es lo que pediste, lo solucionamos sin costo.'),
            'claims_steps'     => $field('textarea', 'Si algo llega mal: pasos', "Escribinos por WhatsApp dentro de las 72 horas de recibirlo.\nSumá el número de pedido y fotos claras donde se vea el problema.\nSi el error es nuestro, lo reimprimimos sin costo o te devolvemos el dinero.", 'Uno por línea.'),
        ],
    ],
];
