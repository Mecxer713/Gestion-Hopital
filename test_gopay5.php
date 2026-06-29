<?php

$payload = [
    "amount"   => 500,
    "devise"   => 'CDF',
    "telephone"=> "+24399000000",
    "myref"    => 'TEST_'.time(),
];

$nonce     = bin2hex(random_bytes(16));
$timestamp = time();

$url = 'https://gopay.gooomart.com/api/v3/payment/init';
$path = parse_url($url, PHP_URL_PATH);
$method    = "POST";

$secret    = "a0VVSVpkMHEwMkg1LzJ0eG5oczA0UT09";
$apiKey    = "QW1lNjhvdCtMK2V0eDk3R0tGb3dmQT09";

$variations = [];

// Variation 1: ksort payload
$sortedPayload = $payload;
ksort($sortedPayload);
$params1 = http_build_query($sortedPayload);
$variations['sorted'] = hash_hmac('sha256', $path . $method . $params1 . $nonce . $timestamp, $secret);

// Variation 2: urlencode values? (http_build_query does it)
// Let's try rawurlencode instead of urlencode
$params2 = http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
$variations['rfc3986'] = hash_hmac('sha256', $path . $method . $params2 . $nonce . $timestamp, $secret);

// Variation 3: sorted + rfc3986
$params3 = http_build_query($sortedPayload, '', '&', PHP_QUERY_RFC3986);
$variations['sorted_rfc3986'] = hash_hmac('sha256', $path . $method . $params3 . $nonce . $timestamp, $secret);

// Variation 4: no http_build_query, just json_encode but without spaces
$params4 = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$variations['json_no_spaces'] = hash_hmac('sha256', $path . $method . $params4 . $nonce . $timestamp, $secret);

foreach ($variations as $name => $sig) {
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => array(
            'Accept: application/json',
            'Content-Type: application/json',
            'x-api-key: ' . $apiKey,
            'x-signature: ' . $sig,
            'x-timestamp: ' . $timestamp,
            'x-nonce: ' . $nonce
        ),
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    echo "Test $name: $response\n";
}
