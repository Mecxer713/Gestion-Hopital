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
$params    = http_build_query($payload);
$message   = $path . $method . $params . $nonce . $timestamp;

$secret    = "a0VVSVpkMHEwMkg1LzJ0eG5oczA0UT09";
$apiKey    = "QW1lNjhvdCtMK2V0eDk3R0tGb3dmQT09";

$signatures = [
    'hex_lower' => hash_hmac('sha256', $message, $secret),
    'hex_upper' => strtoupper(hash_hmac('sha256', $message, $secret)),
    'base64' => base64_encode(hash_hmac('sha256', $message, $secret, true)),
    'base64_decoded_secret_hex' => hash_hmac('sha256', $message, base64_decode($secret)),
    'base64_decoded_secret_base64' => base64_encode(hash_hmac('sha256', $message, base64_decode($secret), true))
];

foreach ($signatures as $name => $sig) {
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
