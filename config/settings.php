<?php
/* Todo lo que el dueño puede cambiar desde el panel, en Contenido. El panel arma los formularios
   con esta lista: para sumar un dato editable alcanza con agregarlo acá y usarlo con setting('clave').
   Un grupo con 'path' tiene su propia pantalla en el panel. 'icons' pone un ícono al lado del nombre.
   'sections' reparte los campos en tarjetas: la clave es el primer campo de cada una. En pantallas anchas van
   de a dos; con 'full' ocupa todo el ancho y con 'tall' queda a la izquierda de las dos que siguen.
   Tipos: text, textarea, number, bool, color, email, url, image. */

$field = static fn (string $type, string $label, string|int|bool $default = '', string $help = ''): array
    => compact('type', 'label', 'default', 'help');

return [
    'local' => [
        'title' => 'Datos del local',
        'icon' => 'storefront',
        'sections' => [
            'name'     => ['Identidad'],
            'address'  => ['Ubicación y horario'],
            'phone'    => ['Contacto'],
            'whatsapp' => ['Redes sociales'],
            'tagline'  => ['Textos de la web', 'full'],
        ],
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
            'address'      => $field('text', 'Dirección', 'Kuanip 715'),
            'city'         => $field('text', 'Ciudad', 'Ushuaia'),
            'hours'        => $field('text', 'Horario', 'Lunes a sábado de 10 a 19 hs', 'Por ejemplo: Lunes a sábado de 10 a 19 hs.'),
            'maps_url'     => $field('url', 'Enlace de Google Maps', 'https://www.google.com/maps/search/?api=1&query=Foto%20Express%20Ushuaia'),
            'phone'        => $field('text', 'Teléfono', '2901 40-3484'),
            'email'        => $field('email', 'Mail para consultas', '', 'Se muestra en la web. Vacío, no aparece.'),
            'notify_email' => $field('email', 'Mail para avisos', '', 'Acá llegan los pedidos y las consultas. No se muestra.'),
            'whatsapp'     => $field('text', 'WhatsApp', '5492901403484', 'Solo números, con país y área: 5492901403484.'),
            'instagram'    => $field('url', 'Instagram', '', 'Enlace completo.'),
            'facebook'     => $field('url', 'Facebook', '', 'Enlace completo.'),
            'tagline'      => $field('text', 'Frase del local', 'Impresión de fotos y ampliaciones en Ushuaia.', 'Aparece al pie de la web.'),
            'legal_name'   => $field('text', 'Razón social y CUIT', '', 'Aparece al pie. Vacío, no se muestra.'),
            'notice'       => $field('text', 'Aviso arriba de la web', 'Sitio en preparación: hay precios y datos por confirmar.', 'Franja fina en todas las páginas. Vacío, no se muestra.'),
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
            'min_order'      => $field('number', 'Compra mínima en productos ($)', 10000),
            'urgent_enabled' => $field('bool', 'Ofrecer retiro urgente', false),
            'urgent_price'   => $field('number', 'Recargo por urgente ($)', 8000),
            'urgent_time'    => $field('text', 'Tiempo del urgente', '3 hs'),
        ],
    ],
    'pagos' => [
        'title' => 'Métodos de pago',
        'icon' => 'wallet',
        'path' => '/admin/pagos',
        'fields' => [
            'pay_mercadopago' => $field('bool', 'Aceptar Mercado Pago', false, 'Necesita la cuenta conectada.'),
            'pay_transfer' => $field('bool', 'Aceptar transferencia', true),
            'bank_alias'   => $field('text', 'Alias'),
            'bank_cbu'     => $field('text', 'CBU o CVU'),
            'bank_name'    => $field('text', 'Banco'),
            'bank_holder'  => $field('text', 'Titular'),
            'pay_store'    => $field('bool', 'Aceptar pago en sucursal', true),
        ],
    ],
    'inicio' => [
        'title' => 'Página de inicio',
        'icon' => 'house',
        'sections' => [
            'home_title'    => ['Portada', 'tall'],
            'trust_title'   => ['Datos destacados'],
            'quality_title' => ['Calidad'],
        ],
        'fields' => [
            'home_title'       => $field('text', 'Título', 'Tus fotos en papel fotográfico, impresas *en minutos*', 'Lo que va entre *asteriscos* sale resaltado.'),
            'home_lead'        => $field('textarea', 'Texto debajo del título', 'Subilas desde el celular o la compu y retiralas en nuestra sucursal de Ushuaia.'),
            'home_image_1'     => $field('image', 'Foto principal 1', 'assets/img/fotos/abrazo.jpg', 'Vertical.'),
            'home_image_2'     => $field('image', 'Foto principal 2', 'assets/img/fotos/faro.jpg', 'Vertical.'),
            'home_image_3'     => $field('image', 'Foto principal 3', 'assets/img/fotos/barco.jpg', 'Se ve con marco Polaroid.'),
            'trust_title'      => $field('text', 'Primero: título', 'Tecnología, longevidad y protección anti UV'),
            'trust_text'       => $field('text', 'Primero: detalle', 'Papel brillo o lustre'),
            'trust2_title'     => $field('text', 'Segundo: título', 'Fotos carnet y pasaportes'),
            'trust2_text'      => $field('text', 'Segundo: detalle', 'También para legajos militares'),
            'quality_title'    => $field('text', 'Título', 'Ajustamos cada foto en luz, color y encuadre'),
            'quality_lead'     => $field('text', 'Texto', 'Una por una, antes de imprimirla.'),
            'quality_points'   => $field('textarea', 'Puntos', "Impreso en papel fotográfico RC con tintas originales de primera categoría.\nListas en el momento o en 24 horas, según cantidad.\nPapel brillo o lustre, con o sin borde blanco.\nTe avisamos si una foto no da para el tamaño elegido.", 'Uno por línea.'),
            'quality_image'    => $field('image', 'Foto', 'assets/img/fotos/puerto.jpg', 'Horizontal. Se muestra antes y después del ajuste.'),
        ],
    ],
    'envios' => [
        'title' => 'Página de envíos y retiro',
        'icon' => 'truck',
        'sections' => [
            'shipping_title' => ['Encabezado'],
            'ready_text'     => ['Tiempos y otras zonas'],
            'claims_lead'    => ['Si algo no salió bien', 'full'],
        ],
        'fields' => [
            'shipping_title'   => $field('text', 'Título', 'Retirá tus fotos en la sucursal'),
            'shipping_lead'    => $field('textarea', 'Texto', 'Te avisamos cuando estén listas y las pasás a buscar por nuestro local de Ushuaia.'),
            'shipping_image'   => $field('image', 'Foto', 'assets/img/fotos/ushuaia.jpg', 'Cuadrada.'),
            'ready_text'       => $field('text', 'Cuándo están listas: resumen', 'Listas en el momento o en 24 horas, según cantidad', 'Se muestra al elegir el tamaño y en el inicio.'),
            'ready_times'      => $field('textarea', 'Cuándo están listas: detalle', "20 a 30 min: Hasta 50 fotos\n1 hora: Más de 50 fotos\n1 día: Más de 100 fotos, de un día para el otro", 'Uno por línea, como «1 hora: Más de 50 fotos».'),
            'shipping_other'   => $field('text', 'Otras zonas', '¿Estás en otra ciudad? Escribinos por WhatsApp.', 'Solo se ve si hay zonas de envío activas.'),
            'claims_lead'      => $field('textarea', 'Texto', 'Respondemos por la impresión, el encuadre y el papel.'),
            'claims_steps'     => $field('textarea', 'Pasos', "Escribinos por WhatsApp dentro de las 72 horas de haber retirado tu pedido.\nSumá el número de pedido y fotos claras donde se vea el problema.\nSi el error es nuestro, volvemos a imprimir tus fotos sin costo.", 'Uno por línea.'),
        ],
    ],
];
