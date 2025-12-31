<?php
function generateSignature($consid, $secretKey, $timestamp) {
    return base64_encode(
        hash_hmac('sha256', $consid . "&" . $timestamp, $secretKey, true)
    );
}

function stringDecrypt($key, $string) {
    $encrypt_method = 'AES-256-CBC';
    $key_hash = hex2bin(hash('sha256', $key));
    $iv = substr($key_hash, 0, 16);

    return openssl_decrypt(
        base64_decode($string),
        $encrypt_method,
        $key_hash,
        OPENSSL_RAW_DATA,
        $iv
    );
}
