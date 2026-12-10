<?php
declare(strict_types=1);

function fetchGooglePlaceDetails(?string $placeId): array
{
    $result = [
        'status' => 'unavailable',
        'rating' => null,
        'review_count' => null,
        'maps_uri' => null,
    ];

    $placeId = trim((string) $placeId);
    if ($placeId === '') {
        $result['status'] = 'not_linked';
        return $result;
    }

    if (strlen($placeId) > 255 || preg_match('/^[A-Za-z0-9_-]+$/D', $placeId) !== 1) {
        error_log('Google Places: invalid stored Place ID.');
        return $result;
    }

    $apiKey = getenv('GOOGLE_MAPS_API_KEY');
    if (!is_string($apiKey) || trim($apiKey) === '') {
        $result['status'] = 'not_configured';
        return $result;
    }

    if (!function_exists('curl_init')) {
        error_log('Google Places: PHP cURL extension is unavailable.');
        return $result;
    }

    $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
    $curl = curl_init($url);
    if ($curl === false) {
        error_log('Google Places: failed to initialize request.');
        return $result;
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT => 4,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => [
            'X-Goog-Api-Key: ' . trim($apiKey),
            'X-Goog-FieldMask: rating,userRatingCount,googleMapsUri',
            'Accept: application/json',
        ],
    ]);

    $response = curl_exec($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if (!is_string($response)) {
        error_log('Google Places: request failed: ' . $curlError);
        return $result;
    }
    if ($httpStatus < 200 || $httpStatus >= 300) {
        error_log('Google Places: API returned HTTP ' . $httpStatus . '.');
        return $result;
    }

    $place = json_decode($response, true);
    if (!is_array($place)) {
        error_log('Google Places: API returned invalid JSON.');
        return $result;
    }

    $rating = $place['rating'] ?? null;
    if (is_numeric($rating) && (float) $rating >= 0 && (float) $rating <= 5) {
        $result['rating'] = (float) $rating;
    }

    $reviewCount = $place['userRatingCount'] ?? null;
    if (is_numeric($reviewCount) && (int) $reviewCount >= 0) {
        $result['review_count'] = (int) $reviewCount;
    }

    $mapsUri = $place['googleMapsUri'] ?? null;
    if (is_string($mapsUri) && filter_var($mapsUri, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($mapsUri, PHP_URL_SCHEME));
        if ($scheme === 'https') {
            $result['maps_uri'] = $mapsUri;
        }
    }

    $result['status'] = 'loaded';
    return $result;
}
