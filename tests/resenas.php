<?php
/* Comprueba que la respuesta de Google se lea bien. No consulta a Google. Uso: php tests/resenas.php */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$result = App\Services\GoogleReviews::parse([
    'rating' => 4.7,
    'userRatingCount' => 120,
    'googleMapsUri' => 'https://maps.google.com/?cid=1',
    'reviews' => [
        ['rating' => 5, 'originalText' => ['text' => 'Muy bien'], 'text' => ['text' => 'Traducida'], 'relativePublishTimeDescription' => 'hace un mes',
         'googleMapsUri' => 'https://maps.google.com/r', 'authorAttribution' => ['displayName' => 'Ana', 'uri' => 'https://maps.google.com/a', 'photoUri' => 'https://lh3.googleusercontent.com/a']],
        ['rating' => 3],
    ],
]);
$checks = [
    'puntaje' => $result['rating'] === 4.7 && $result['total'] === 120,
    'texto original' => $result['reviews'][0]['text'] === 'Muy bien' && $result['reviews'][0]['author'] === 'Ana',
    'reseña sin texto ni autor' => $result['reviews'][1]['text'] === '' && $result['reviews'][1]['stars'] === 3,
    'local sin reseñas' => App\Services\GoogleReviews::parse([])['reviews'] === [],
];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'Bien' : 'MAL') . ": $name\n";
}
exit(in_array(false, $checks, true) ? 1 : 0);
