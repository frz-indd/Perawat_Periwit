<?php
declare(strict_types=1);

function fetchGooglePlaceDetails(?string $placeId): array
{
    $result = [
        'status' => 'unavailable',
        'rating' => null,
        'review_count' => null,
        'reviews' => [],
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
            'X-Goog-FieldMask: rating,userRatingCount,reviews,googleMapsUri',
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

    foreach (array_slice(is_array($place['reviews'] ?? null) ? $place['reviews'] : [], 0, 5) as $review) {
        if (!is_array($review)) {
            continue;
        }

        $reviewRating = $review['rating'] ?? null;
        if (!is_numeric($reviewRating) || (float) $reviewRating < 1 || (float) $reviewRating > 5) {
            continue;
        }

        $text = $review['text']['text'] ?? '';
        $author = $review['authorAttribution'] ?? [];
        $authorName = is_array($author) && is_string($author['displayName'] ?? null)
            ? trim($author['displayName'])
            : '';
        $authorUri = is_array($author) && is_string($author['uri'] ?? null)
            ? $author['uri']
            : '';
        if ($authorUri !== '' && filter_var($authorUri, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($authorUri, PHP_URL_SCHEME));
            if ($scheme !== 'https') {
                $authorUri = '';
            }
        } else {
            $authorUri = '';
        }

        $result['reviews'][] = [
            'rating' => (float) $reviewRating,
            'text' => is_string($text) ? trim($text) : '',
            'author_name' => $authorName !== '' ? $authorName : 'Pengguna Google',
            'author_uri' => $authorUri,
            'published' => is_string($review['relativePublishTimeDescription'] ?? null)
                ? trim($review['relativePublishTimeDescription'])
                : '',
        ];
    }

    $result['status'] = 'loaded';
    return $result;
}
