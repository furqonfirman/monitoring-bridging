<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/xsignature.php';
$config = require __DIR__ . '/config.php';

use LZCompressor\LZString;

header('Content-Type: application/json; charset=utf-8');

// --- Konfigurasi
$baseUrl   = "https://apijkn.bpjs-kesehatan.go.id/vclaim-rest";
$consid    = $config['consid'];
$secretKey = $config['secretKey'];
$userKey   = $config['userKey'];

date_default_timezone_set("UTC");
$timestamp = strval(time());
$signature = generateSignature($consid, $secretKey, $timestamp);

$noSEP = isset($_GET['sep']) ? $_GET['sep'] : "0195R0290825V021059";
$url   = "$baseUrl/SEP/$noSEP";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-cons-id: $consid",
    "X-timestamp: $timestamp",
    "X-signature: $signature",
    "user_key: $userKey",
    "Content-Type: application/json; charset=utf-8"
]);
$response = curl_exec($ch);
curl_close($ch);

$json = json_decode($response, true);

// --- Jika response terenkripsi, lakukan dekripsi + dekompresi
if (isset($json['response']) && !empty($json['response'])) {
    $key       = $consid . $secretKey . $timestamp;
    $decrypted = stringDecrypt($key, $json['response']);
    $decompressed = LZString::decompressFromEncodedURIComponent($decrypted);

    if ($decompressed) {
        $json['response'] = json_decode($decompressed, true);
    } else {
        $json['response'] = json_decode($decrypted, true);
    }
}

echo json_encode($json, JSON_PRETTY_PRINT);
