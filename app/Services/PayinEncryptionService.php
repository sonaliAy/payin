<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class PayinEncryptionService
{
    protected $key;

    public function __construct()
    {
        // Key should be 32 bytes (256 bits)
        $this->key = base64_decode(env('PAYIN_ENCRYPTION_KEY'));
    }

    public function encrypt($data)
    {
        try {
            $plaintext = json_encode($data);
            $cipher = "aes-256-gcm";
            $ivLen = openssl_cipher_iv_length($cipher);
            $iv = openssl_random_pseudo_bytes($ivLen);
            $tag = ""; // will be filled by openssl_encrypt

            $ciphertext = openssl_encrypt($plaintext, $cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

            // Construct the final data payload: IV + Ciphertext
            // Usually, standard GCM implementations verify IV attached or separate.
            // Looking at the sample, "data" is base64 encoded.
            // Common practice: base64(IV . Ciphertext) or just Ciphertext if IV is derived. 
            // However, the sample input has 'data' and 'authTag'. 
            // Let's assume 'data' is base64(IV . ciphertext) OR just ciphertext and IV is implicit? 
            // OR 'data' = base64(iv . ciphertext). Verify with sample?
            // "data": "zJtvbxxkz+rde2Mau2b5Ux7oWnccKg2u8MoP10W2JodZiiocmioYptO6wLgVemFY2EsTxPGPocr4V7qtufckI06dSeWeBsSFi8SSGxinQoQG5S4uqpWH15jyJptianv50yK/LzlipR1jfU6jB5MZaoh9OSo8JLZCjJJEv20ZumQ1SVhl9Pw2pkTTdIHwK6gW/gz5UJZ6yjQfGo72KEpa8ZmtlWSRsFi6iVEgzIDIrLYdQu9Vufgko1FlNvEl/AX9QNQ3fsh0V6q7gfuhKe9pUrTAhw==",
            // "authTag": "bEgQpLpmUxz1amZXctMQ4g=="

            // If I look at just the length... it's long.
            // Let's try to assume a standard structure:
            // data = base64(IV . EncryptedContent) or just base64(EncryptedContent) and IV is fixed/derived?
            // GCM needs unique IV.

            // Let's implement IV prepended to ciphertext then base64 encoded for 'data'.
            // And authTag separate.

            $encryptedData = base64_encode($iv . $ciphertext);
            $authTag = base64_encode($tag);

            return [
                'data' => $encryptedData,
                'authTag' => $authTag
            ];
        } catch (Exception $e) {
            Log::error("Encryption Error: " . $e->getMessage());
            throw new Exception("Error invalid encrypted data");
        }
    }

    public function decrypt($encryptedData, $authTag)
    {
        try {
            $encryptedData = base64_decode($encryptedData);
            $authTag = base64_decode($authTag);
            $cipher = "aes-256-gcm";
            $ivLen = openssl_cipher_iv_length($cipher);

            // Extract IV from the beginning of the data
            $iv = substr($encryptedData, 0, $ivLen);
            $ciphertext = substr($encryptedData, $ivLen);

            $decrypted = openssl_decrypt($ciphertext, $cipher, $this->key, OPENSSL_RAW_DATA, $iv, $authTag);

            if ($decrypted === false) {
                throw new Exception("Decryption failed");
            }

            return json_decode($decrypted, true);
        } catch (Exception $e) {
            Log::error("Decryption Error: " . $e->getMessage());
            throw new Exception("Error invalid encrypted data");
        }
    }
}
