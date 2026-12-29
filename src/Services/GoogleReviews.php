<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/** Reseñas del local en Google Maps (Places API). Google no permite guardarlas: se piden cada vez que se muestran. */
final class GoogleReviews
{
    /** Google regala 1.000 consultas por mes. Con este tope por día nunca se llega a pagar. */
    private const DAILY_LIMIT = 30;
    private const FIELDS = 'rating,userRatingCount,googleMapsUri,reviews';

    private string $key;
    private string $placeId;

    public function __construct(Config $config, private Throttle $throttle)
    {
        $google = $config->get('google', []);
        $this->key = (string) ($google['api_key'] ?? '');
        $this->placeId = (string) ($google['place_id'] ?? '');
    }

    public function isEnabled(): bool
    {
        return $this->key !== '' && $this->placeId !== '';
    }

    /** Devuelve null si no está configurado, se llegó al tope del día o Google no respondió. */
    public function fetch(): ?array
    {
        if (!$this->isEnabled() || !$this->throttle->allowPerDay('google-reviews', self::DAILY_LIMIT)) {
            return null;
        }
        $curl = curl_init('https://places.googleapis.com/v1/places/' . rawurlencode($this->placeId) . '?languageCode=es-419');
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => ["X-Goog-Api-Key: $this->key", 'X-Goog-FieldMask: ' . self::FIELDS],
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status !== 200) {
            $reason = json_decode((string) $body, true)['error']['message'] ?? curl_error($curl);
            error_log("Reseñas de Google: respuesta $status. $reason");
            return null;
        }
        return self::parse((array) json_decode((string) $body, true));
    }

    /** Se muestran todas las que manda Google, sin elegir. */
    public static function parse(array $place): array
    {
        return [
            'rating' => (float) ($place['rating'] ?? 0),
            'total' => (int) ($place['userRatingCount'] ?? 0),
            'url' => (string) ($place['googleMapsUri'] ?? ''),
            'reviews' => array_map(static fn (array $r): array => [
                'author' => (string) ($r['authorAttribution']['displayName'] ?? 'Usuario de Google'),
                'authorUrl' => (string) ($r['authorAttribution']['uri'] ?? ''),
                'photo' => (string) ($r['authorAttribution']['photoUri'] ?? ''),
                'stars' => (int) round((float) ($r['rating'] ?? 0)),
                'text' => (string) ($r['originalText']['text'] ?? $r['text']['text'] ?? ''),
                'when' => (string) ($r['relativePublishTimeDescription'] ?? ''),
                'url' => (string) ($r['googleMapsUri'] ?? ''),
            ], array_values($place['reviews'] ?? [])),
        ];
    }
}
