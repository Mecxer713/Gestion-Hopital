<?php

$payload = [
    "amount"   => 50,
    "devise"   => 'CDF',
    "telephone"=> "+24381000000",
    "myref"    => 'TEST_'.time(),
];

$nonce     = bin2hex(random_bytes(16));
$timestamp = time();

$url = 'https://gopay.gooomart.com/api/v3/payment/init';
$path = parse_url($url, PHP_URL_PATH);
$method    = "POST";
$params    = http_build_query($payload); // => amount=50&devise=CDF&telephone=%2B24381000000&myref=TEST_...
$message   = $path . $method . $params . $nonce . $timestamp;

$secret    = "a0VVSVpkMHEwMkg1LzJ0eG5oczA0UT09";
$apiKey    = "QW1lNjhvdCtMK2V0eDk3R0tGb3dmQT09";

$signature = hash_hmac('sha256', $message, $secret);

// Test 1: JSON body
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
echo "Test JSON: $response\n";

// Test 2: Form URL Encoded
$curl2 = curl_init();
curl_setopt_array($curl2, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => http_build_query($payload),
    CURLOPT_HTTPHEADER => array(
        'Accept: application/json',
        'Content-Type: application/x-www-form-urlencoded',
        'x-api-key: ' . $apiKey,
        'x-signature: ' . $signature,
        'x-timestamp: ' . $timestamp,
        'x-nonce: ' . $nonce
    ),
));
$response2 = curl_exec($curl2);
echo "Test Form: $response2\n";

// Test 3: Raw JSON signature
$message3 = $path . $method . json_encode($payload) . $nonce . $timestamp;
$signature3 = hash_hmac('sha256', $message3, $secret);
$curl3 = curl_init();
curl_setopt_array($curl3, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => array(
        'Accept: application/json',
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'x-signature: ' . $signature3,
        'x-timestamp: ' . $timestamp,
        'x-nonce: ' . $nonce
    ),
));
$response3 = curl_exec($curl3);
echo "Test JSON (JSON Signature): $response3\n";

// Test 4: empty params string for signature (if server reads empty POST)
$message4 = $path . $method . '' . $nonce . $timestamp;
$signature4 = hash_hmac('sha256', $message4, $secret);
$curl4 = curl_init();
curl_setopt_array($curl4, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => array(
        'Accept: application/json',
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'x-signature: ' . $signature4,
        'x-timestamp: ' . $timestamp,
        'x-nonce: ' . $nonce
    ),
));
$response4 = curl_exec($curl4);
echo "Test JSON (Empty Params Signature): $response4\n";
