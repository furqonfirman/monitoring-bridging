<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Composer autoloader
require_once __DIR__ . '/vendor/autoload.php';

require __DIR__ . '/xsignature.php';
$config = require __DIR__ . '/config.php';

use LZCompressor\LZString;

header('Content-Type: application/json; charset=utf-8');

// --- Konfigurasi dan parameter
$baseUrl   = "https://apijkn.bpjs-kesehatan.go.id/vclaim-rest";
$consid    = $config['consid'];
$secretKey = $config['secretKey'];
$userKey   = $config['userKey'];

date_default_timezone_set("UTC");
$timestamp = strval(time());
$signature = generateSignature($consid, $secretKey, $timestamp);

$noSEP = isset($_GET['sep']) ? $_GET['sep'] : "0195R0290522V0052071";
$url   = "$baseUrl/SEP/$noSEP";

// --- CURL request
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
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

// --- Cek error CURL
if ($curlErr) {
    echo json_encode([
        "metaData" => ["code" => "500", "message" => "CURL Error"],
        "debug"    => ["curl_error" => $curlErr]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// --- Cek kode HTTP
if ($httpCode !== 200) {
    echo json_encode([
        "metaData" => ["code" => $httpCode, "message" => "HTTP Error"],
        "raw"      => $response
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// --- Decode JSON mentah
$json = json_decode($response, true);
if (!$json) {
    echo json_encode([
        "metaData" => ["code" => "500", "message" => "Response bukan JSON"],
        "raw"      => $response
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($json['response'])) {
    echo json_encode([
        "metaData" => ["code" => "500", "message" => "Response tidak valid (tidak ada field response)"],
        "raw"      => $json
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// --- DECRYPT: AES 256 CBC
$key = $consid . $secretKey . $timestamp;
$decrypted = stringDecrypt($key, $json['response']);

// --- DECOMPRESS: LZString
$decompressed = LZString::decompressFromEncodedURIComponent($decrypted);

// --- Parse akhir
if ($decompressed) {
    $responseData = json_decode($decompressed, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $responseData = [
            "debug" => "JSON decode gagal setelah decompress",
            "raw"   => $decompressed
        ];
    }
} else {
    // Fallback jika decompress gagal
    $tryJson = json_decode($decrypted, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $responseData = $tryJson;
    } else {
        $responseData = [
            "debug" => "Decompress gagal / bukan JSON",
            "raw"   => $decrypted
        ];
    }
}

// --- Output akhir
echo json_encode([
    "metaData" => $json['metaData'],
    "response" => $responseData,
], JSON_PRETTY_PRINT);
