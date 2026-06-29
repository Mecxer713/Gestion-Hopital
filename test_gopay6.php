<?php

$payload = [
    "amount"   => 500,
    "devise"   => 'CDF',
    "telephone"=> "+24399000000",
    "myref"    => 'TEST_'.time(),
];

$nonce     = bin2hex(random_bytes(16));
$timestamp = time();
$timestampMs = round(microtime(true) * 1000);

$url = 'https://gopay.gooomart.com/api/v3/payment/init';
$path = parse_url($url, PHP_URL_PATH);
$method    = "POST";
$params    = http_build_query($payload);

$secret    = "a0VVSVpkMHEwMkg1LzJ0eG5oczA0UT09";
$apiKey    = "QW1lNjhvdCtMK2V0eDk3R0tGb3dmQT09";

$variations = [];

// 1. Lowercase method
$variations['method_lower'] = [
    'sig' => hash_hmac('sha256', $path . 'post' . $params . $nonce . $timestamp, $secret),
    'ts' => $timestamp
];

// 2. Timestamp in milliseconds
$variations['ts_ms'] = [
    'sig' => hash_hmac('sha256', $path . $method . $params . $nonce . $timestampMs, $secret),
    'ts' => $timestampMs
];

// 3. Path without /api/v3
$variations['path_short'] = [
    'sig' => hash_hmac('sha256', '/payment/init' . $method . $params . $nonce . $timestamp, $secret),
    'ts' => $timestamp
];

// 4. Empty secret key (what if API key is wrong and backend uses empty secret?)
$variations['empty_secret'] = [
    'sig' => hash_hmac('sha256', $path . $method . $params . $nonce . $timestamp, ''),
    'ts' => $timestamp
];

// 5. URL full path
$variations['full_url'] = [
    'sig' => hash_hmac('sha256', $url . $method . $params . $nonce . $timestamp, $secret),
    'ts' => $timestamp
];

foreach ($variations as $name => $data) {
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
            'x-signature: ' . $data['sig'],
            'x-timestamp: ' . $data['ts'],
            'x-nonce: ' . $nonce
        ),
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    echo "Test $name: $response\n";
}
