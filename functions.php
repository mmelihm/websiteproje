<?php
define('LANG', 'en-US');
define('BASE_IMG', 'https://image.tmdb.org/t/p/w500');
define('BASE_IMG_ORIGINAL', 'https://image.tmdb.org/t/p/original');

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token): bool {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function makeApiRequest(string $endpoint, array $params = []): array {
    $apiKey = getenv('TMDB_API_KEY');
    if (!$apiKey) {
        throw new RuntimeException('TMDB_API_KEY is not configured.');
    }

    $url = 'https://api.themoviedb.org/3' . $endpoint . '?' . http_build_query(
        ['api_key' => $apiKey, 'language' => LANG] + $params
    );

    $ch = curl_init();
    if ($ch === false) {
        throw new RuntimeException('Could not initialize the TMDB request.');
    }

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('TMDB request failed: ' . $error);
    }

    if ($status < 200 || $status >= 300) {
        throw new RuntimeException('TMDB returned HTTP ' . $status . '.');
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        throw new RuntimeException('TMDB returned an invalid response.');
    }

    return $data;
}
?>