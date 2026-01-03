<?php
 
require 'vendor/autoload.php';
 
use Illuminate\Support\Facades\Http;
 
// Mock Env for script if needed, or just hardcode keys
$key = base64_decode("MTIzNDU2Nzg5MDEyMzQ1Njc4OTAxMjM0NTY3ODkwMTI=");
$clientSecret = "test_secret";
$serviceId = "test_service_id";
$baseUrl = "http://127.0.0.1:8000/api/payin/api/v2/t12/external/upi/qr";
 
function encryptData($data, $key)
{
    if (is_array($data))
        $data = json_encode($data);
    $cipher = "aes-256-gcm";
    $ivLen = openssl_cipher_iv_length($cipher);
    $iv = openssl_random_pseudo_bytes($ivLen);
    $tag = "";
    $ciphertext = openssl_encrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv, $tag);
    return [
        'data' => base64_encode($iv . $ciphertext),
        'authTag' => base64_encode($tag)
    ];
}
 
function decryptData($encryptedData, $authTag, $key)
{
    $encryptedData = base64_decode($encryptedData);
    $authTag = base64_decode($authTag);
    $cipher = "aes-256-gcm";
    $ivLen = openssl_cipher_iv_length($cipher);
    $iv = substr($encryptedData, 0, $ivLen);
    $ciphertext = substr($encryptedData, $ivLen);
    $decrypted = openssl_decrypt($ciphertext, $cipher, $key, OPENSSL_RAW_DATA, $iv, $authTag);
    return $decrypted;
}
 
// 1. Test Generate Intent
echo "Testing Generate Intent...\n";
$payload = [
    "amount" => "10.00",
    "remark" => "test_remark",
    "refId" => "TEST-REF-" . rand(1000, 9999)
];
$encrypted = encryptData($payload, $key);
 
$ch = curl_init($baseUrl . "/generate/intent");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Accept: application/json",
    "client_secret: $clientSecret",
    "serviceid: $serviceId"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($encrypted));
 
$response = curl_exec($ch);
curl_close($ch);
 
echo "Raw Response: $response\n";
$json = json_decode($response, true);
 
if (isset($json['data']) && isset($json['success']) && $json['success'] == 'true') {
    $decrypted = decryptData($json['data'], $json['authTag'], $key);
    echo "Decrypted Response: $decrypted\n";
    $txData = json_decode($decrypted, true);
    $txId = $txData['transactionId'] ?? null;
 
    // 2. Test Status
    if ($txId) {
        echo "\nTesting Status Check for TX: $txId\n";
        $statusPayload = ["transactionId" => $txId];
        $encryptedStatus = encryptData($statusPayload, $key);
 
        $ch2 = curl_init($baseUrl . "/status");
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "client_secret: $clientSecret",
            "serviceid: $serviceId"
        ]);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($encryptedStatus));
 
        $response2 = curl_exec($ch2);
        curl_close($ch2);
 
        echo "Raw Response Status: $response2\n";
        $json2 = json_decode($response2, true);
        if (isset($json2['data']) && $json2['success'] == 'true') {
            $decryptedStatus = decryptData($json2['data'], $json2['authTag'], $key);
            echo "Decrypted Status: $decryptedStatus\n";
        }
    }
} else {
    echo "Intent Generation Failed.\n";
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "Error: Invalid JSON response from server.\n";
    }
    if (isset($json['message'])) {
        echo "Server Message: " . $json['message'] . "\n";
    }
    if (isset($json['exception'])) {
        echo "Exception: " . $json['exception'] . "\n";
    }
}
 