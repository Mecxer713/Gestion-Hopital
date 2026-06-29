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

// THE CORRECT KEYS FROM .ENV
$apiKey    = "QW1lNjhvdCtMK2V0eDk3R0tGb3dmQT09";
$secret    = "S1lFaDBYR0t0VFNKNGx3YlZzUVJFQT09";

$message   = $path . $method . $params . $nonce . $timestamp;
$signature = hash_hmac('sha256', $message, $secret);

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
        'x-signature: ' . $signature,
        'x-timestamp: ' . $timestamp,
        'x-nonce: ' . $nonce
    ),
));
$response = curl_exec($curl);
curl_close($curl);
echo "Test Correct Keys: $response\n";
