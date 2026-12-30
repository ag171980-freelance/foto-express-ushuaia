<?php
/* Listas simples del panel. Cada una describe su tabla, qué columnas muestra y qué campos se editan;
   el listado y el formulario salen de acá (ListController).
   filter (opcional): campo de tipo select que arma las pestañas para filtrar.
   Tipos: text, textarea, number, percent, zip, bool, date, select. */

use App\Repositories\ContentRepository;

$field = static fn (string $type, string $label, array $extra = []): array => ['type' => $type, 'label' => $label] + $extra;

return [
    'cupones' => [
        'table' => 'coupons',
        'title' => 'Cupones',
        'new' => 'Nuevo cupón',
        'lead' => 'Códigos que el cliente escribe en el carrito.',
        'order' => 'is_active DESC, code',
        'columns' => ['code', 'percent', 'expires_on', 'is_active'],
        'fields' => [
            'code'       => $field('text', 'Código', ['required' => true, 'max' => 30, 'upper' => true, 'help' => 'Sin espacios. Por ejemplo: VERANO15.']),
            'percent'    => $field('percent', 'Descuento (%)', ['required' => true]),
            'expires_on' => $field('date', 'Vence el', ['help' => 'Vacío, no vence.']),
            'is_active'  => $field('bool', 'Activo', ['default' => 1]),
        ],
    ],
    'descuentos' => [
        'table' => 'volume_discounts',
        'title' => 'Descuentos por cantidad',
        'new' => 'Nuevo descuento',
        'lead' => 'Se aplican solos cuando piden muchas copias del mismo tamaño. En cada tamaño se elige si los usa.',
        'order' => 'min_qty',
        'columns' => ['min_qty', 'percent'],
        'fields' => [
            'min_qty' => $field('number', 'Desde cuántas copias', ['required' => true, 'min' => 2]),
            'percent' => $field('percent', 'Descuento (%)', ['required' => true]),
        ],
    ],
    'envios' => [
        'table' => 'shipping_zones',
        'title' => 'Zonas de envío',
        'new' => 'Nueva zona',
        'lead' => 'Envíos con precio fijo según el código postal. El retiro en sucursal siempre está disponible: sin zonas activas, es la única opción y la web no habla de envíos.',
        'order' => 'position, id',
        'columns' => ['name', 'price', 'zip_from', 'zip_to', 'is_active'],
        'fields' => [
            'name'      => $field('text', 'Nombre', ['required' => true, 'max' => 80]),
            'detail'    => $field('text', 'Detalle', ['max' => 190, 'help' => 'Por ejemplo, cuánto tarda.']),
            'price'     => $field('number', 'Precio ($)', ['required' => true, 'min' => 0, 'money' => true]),
            'zip_from'  => $field('zip', 'Código postal desde', ['required' => true]),
            'zip_to'    => $field('zip', 'Código postal hasta', ['required' => true, 'help' => 'Si es uno solo, repetí el mismo.']),
            'position'  => $field('number', 'Orden', ['min' => 0, 'default' => 0]),
            'is_active' => $field('bool', 'Activa', ['default' => 1]),
        ],
    ],
    'preguntas' => [
        'table' => 'faqs',
        'title' => 'Preguntas frecuentes',
        'new' => 'Nueva pregunta',
        'lead' => 'Se muestran en Ayuda y, las que elijas, también en el inicio.',
        'order' => 'position, id',
        'columns' => ['question', 'topic', 'on_home', 'is_active'],
        'filter' => 'topic',
        'fields' => [
            'question'  => $field('text', 'Pregunta', ['required' => true, 'max' => 190]),
            'topic'     => $field('select', 'Tema', ['options' => ContentRepository::TOPICS]),
            'position'  => $field('number', 'Orden', ['min' => 0, 'default' => 0]),
            'answer'    => $field('textarea', 'Respuesta', ['required' => true, 'tokens' => true]),
            'on_home'   => $field('bool', 'Mostrar en el inicio'),
            'is_active' => $field('bool', 'Visible', ['default' => 1]),
        ],
    ],
];
