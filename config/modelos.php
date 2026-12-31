<?php
/* Modelos para diseñar un producto en la web, por dirección del producto (slug).
   Para sacar el diseñador, borrar el producto de esta lista: vuelve a pedir solo la foto y la frase.

   Las medidas van en milímetros, desde arriba a la izquierda. En una taza con el asa a la derecha
   se ve la mitad derecha del diseño, y con el asa a la izquierda, la otra.

   fondo:  color.
   fotos:  dónde va la foto del cliente: x, y, ancho, alto, forma (rectangulo, redondeada, circulo o corazon) y giro en grados.
   marcos: rectángulos de color que van detrás de las fotos: x, y, ancho, alto, color y giro.
   sombra: franja oscura abajo, para leer un texto claro sobre la foto.
   texto:  x, y, ancho, alto, color, letra (hand o sans) y giro.
   imagen: PNG con el hueco de la foto transparente (assets/img/tazas/...). Va arriba de las fotos. Opcional.

   Estos modelos son de ejemplo hasta que el local mande los suyos. La medida también: falta la que usa para imprimir. */
return [
    'taza-personalizada' => [
        'ancho' => 200,
        'alto' => 90,
        'vista' => ['Blanca' => 'assets/img/tazas/blanca.jpg', 'Mágica negra' => 'assets/img/tazas/magica.jpg'],
        'magicas' => ['Mágica negra'],   // negras en frío: el diseño aparece con el calor
        'ejemplo' => 'assets/img/fotos/abrazo.jpg',
        'modelos' => [
            'clasico' => [
                'nombre' => 'Clásico',
                'fondo' => '#ffffff',
                'fotos' => [[122, 8, 70, 74, 'redondeada', 0]],
                'texto' => [10, 15, 92, 60, '#19171c', 'hand', 0],
            ],
            'polaroid' => [
                'nombre' => 'Polaroid',
                'fondo' => '#cfe8f5',
                'marcos' => [[128, 6, 64, 78, '#ffffff', 4]],
                'fotos' => [[132, 10, 56, 60, 'rectangulo', 4]],
                'texto' => [12, 15, 92, 60, '#19171c', 'hand', -3],
            ],
            'corazon' => [
                'nombre' => 'Corazón',
                'fondo' => '#fbdde2',
                'fotos' => [[118, 8, 80, 74, 'corazon', 0]],
                'texto' => [10, 15, 92, 60, '#8f1d38', 'hand', 0],
            ],
            'redondo' => [
                'nombre' => 'Redondo',
                'fondo' => '#1f3d4d',
                'fotos' => [[122, 8, 74, 74, 'circulo', 0]],
                'texto' => [10, 18, 92, 54, '#ffffff', 'sans', 0],
            ],
            'completa' => [
                'nombre' => 'Foto completa',
                'fondo' => '#ffffff',
                'fotos' => [[0, 0, 200, 90, 'rectangulo', 0]],
                'sombra' => true,
                'texto' => [122, 60, 72, 24, '#ffffff', 'sans', 0],
            ],
            'dos-lados' => [
                'nombre' => 'De los dos lados',
                'fondo' => '#ffffff',
                'fotos' => [[5, 8, 62, 74, 'redondeada', 0], [133, 8, 62, 74, 'redondeada', 0]],
                'texto' => [73, 12, 54, 66, '#19171c', 'hand', 0],
            ],
        ],
    ],
];
