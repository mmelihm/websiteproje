<?php
define('API_KEY', '21dd6b23c6f781e451e169a24375bc18'); 
define('LANG', 'en-US'); 
define('BASE_IMG', 'https://image.tmdb.org/t/p/w500');
define('BASE_IMG_ORIGINAL', 'https://image.tmdb.org/t/p/original');

function makeApiRequest($endpoint, $params = []) {
    $url = "https://api.themoviedb.org/3" . $endpoint . "?api_key=" . API_KEY . "&language=" . LANG;
    
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $url .= "&" . $key . "=" . urlencode($value);
        }
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    
    if(curl_errno($ch)){
        return [];
    }
    
    curl_close($ch);
    
    return json_decode($response, true);
}
?>