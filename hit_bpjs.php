<?php
date_default_timezone_set('Asia/Jakarta');
require 'vendor/autoload.php';
use WebSocket\Client;

$config = require 'config_url.php';

$apis = [
    ['type'=>'VClaim','name'=>'Get SEP','endpoint'=>'/SEP/0195R0290825V016071'],
    ['type'=>'VClaim','name'=>'Get Diagnosa','endpoint'=>'/referensi/diagnosa/flu'],
    ['type'=>'VClaim','name'=>'Get Poli','endpoint'=>'/referensi/poli/THT'],
    ['type'=>'VClaim','name'=>'Get SRK','endpoint'=>'/RencanaKontrol/noSuratKontrol/0195R0290825K009630'],
    ['type'=>'VClaim','name'=>'Get Rujukan','endpoint'=>'/Rujukan/RS/0195R0290823B000055'],
    ['type'=>'VClaim','name'=>'Get Finger','endpoint'=>'/SEP/FingerPrint/Peserta/0001798373079/TglPelayanan/2025-08-23'],
    ['type'=>'VClaim','name'=>'Get Peserta noka','endpoint'=>'/Peserta/nokartu/0001798373079/tglSEP/2025-08-23'],
    ['type'=>'VClaim','name'=>'Get Dokter DPJP','endpoint'=>'/referensi/dokter/pelayanan/2/tglPelayanan/2025-08-23/Spesialis/THT'],
    ['type'=>'JKN','name'=>'Get Poli','endpoint'=>'/ref/poli'],
    ['type'=>'JKN','name'=>'Get Dokter','endpoint'=>'/ref/dokter'],
    ['type'=>'JKN','name'=>'Get Jadwal Dokter','endpoint'=>'/jadwaldokter/kodepoli/THT/tanggal/2025-08-23'],
    ['type'=>'JKN','name'=>'Get Pasien FP','endpoint'=>'/ref/pasien/fp/identitas/noka/noidentitas/0001798373079'],
    ['type'=>'JKN','name'=>'Get Antrean Per Tanggal','endpoint'=>'/antrean/pendaftaran/tanggal/2025-08-23'],
    ['type'=>'JKN','name'=>'Get Antrian Belum Dilayani','endpoint'=>'/antrean/pendaftaran/aktif'],
    ['type'=>'APLICARE','name'=>'Get Referensi Kamar','endpoint'=>'/rest/ref/kelas'],
    ['type'=>'APLICARE','name'=>'Get Ketersediaan Kamar RS','endpoint'=>'/rest/bed/read/0195R029/1/50']
];

$interval      = 60; 
$failThreshold = 10; 
$consecutiveFail = 0;
$lastSuccessSend = time();

echo "Websocket monitor start (interval {$interval}s)...\n";

function sendWS(array $data) {
    try {
        $client = new Client("ws://127.0.0.1:8080", ['timeout'=>3]);
        $client->send(json_encode($data));
        $client->close();
        return true;
    } catch (Exception $e) {
        echo "❌ Gagal kirim WS: {$e->getMessage()}\n";
        return false;
    }
}

function requestAPI(array $cfg, string $url) {
    $timestamp = time();
    $signature = base64_encode(hash_hmac('sha256', $cfg['consid']."&".$timestamp, $cfg['secretKey'], true));

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "X-cons-id: {$cfg['consid']}",
        "X-timestamp: $timestamp",
        "X-signature: $signature",
        "user_key: {$cfg['userKey']}"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $status = ($response && $httpCode === 200) ? 'CONNECTED' : 'DISCONNECTED';
    return [$status, $response];
}

while (true) {
    $cycleSuccess = true;

    foreach ($apis as $api) {
        $cfg = $config[$api['type']];
        $url = $cfg['base_url'] . $api['endpoint'];
        echo "🔹 Testing {$api['type']} - {$api['name']}\n";

        $start = microtime(true);
        [$status, $response] = requestAPI($cfg, $url);
        $responseTime = round((microtime(true) - $start)*1000, 2);

        echo "✅ {$api['name']} - {$status} ({$responseTime} ms)\n";

        $wsData = [
            'type' => 'bpjs_hit',
            'api' => $api['type'],
            'name' => $api['name'],
            'endpoint' => $api['endpoint'],
            'status' => $status,
            'responseTime' => $responseTime,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        if (!sendWS($wsData)) {
            $cycleSuccess = false;
        } else {
            $lastSuccessSend = time();
        }

        if ($status !== 'CONNECTED') {
            $cycleSuccess = false;
        }

        usleep(500000); // jeda 0.5 detik per request
    }

    // cek WS timeout
    if (time() - $lastSuccessSend > $interval) {
        echo "⚠ Tidak kirim data ke WS selama {$interval}s. Exit.\n";
        exit(1); // Supervisor akan restart
    }

    $consecutiveFail = $cycleSuccess ? 0 : $consecutiveFail+1;

    if ($consecutiveFail >= $failThreshold) {
        echo "⚠ Gagal terus-menerus {$consecutiveFail} kali. Exit.\n";
        exit(1);
    }

    echo "⏱ Next cycle dalam {$interval}s...\n\n";
    sleep($interval);
}
