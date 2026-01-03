<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\PayinEncryptionService;
use Illuminate\Support\Facades\Log;

class PayinSecurityMiddleware
{
    protected $encryptionService;

    public function __construct(PayinEncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Validate Headers
        $clientSecret = $request->header('client_secret');
        $serviceId = $request->header('serviceid');

        if ($clientSecret !== env('PAYIN_CLIENT_SECRET') || $serviceId !== env('PAYIN_SERVICE_ID')) {
            return response()->json([
                'statusCode' => '500',
                'message' => 'Client ID not found',
                'success' => 'false',
                'error' => 'Client ID not found',
                'timestamp' => gmdate('D M d Y H:i:s \G\M\T+0000 (\C\o\o\r\d\i\n\a\t\e\d \U\n\i\v\e\r\s\a\l \T\i\m\e)'),
                'data' => 'ERROR', // Or encrypted placeholder
                'authTag' => ''
            ], 200);
        }

        // 2. Decrypt Request Body
        if ($request->isMethod('post') && $request->has('data') && $request->has('authTag')) {
            try {
                $decryptedData = $this->encryptionService->decrypt($request->input('data'), $request->input('authTag'));
                $request->merge($decryptedData);
            } catch (\Exception $e) {
                return response()->json([
                    'statusCode' => '500',
                    'message' => 'Error invalid encrypted data',
                    'success' => 'false',
                    'error' => 'Error invalid encrypted data',
                    'timestamp' => gmdate('D M d Y H:i:s \G\M\T+0000 (\C\o\o\r\d\i\n\a\t\e\d \U\n\i\v\e\r\s\a\l \T\i\m\e)'),
                    'data' => $this->encryptErrorResponse('Error invalid encrypted data'),
                    'authTag' => ''
                ]);
            }
        }

        $response = $next($request);

        // 3. Encrypt Response Body
        $content = $response->getContent();
        $data = json_decode($content, true);

        if (is_array($data)) {
            // Check for our custom structure: meta + payload
            $meta = isset($data['meta']) ? $data['meta'] : [];
            $payload = isset($data['payload']) ? $data['payload'] : $data;

            // If payload is null (e.g. error case where data is ERROR or null), handle gracefully
            // If payload is a string (e.g. "ERROR"), encrypt it directly?
            // "data": "zQU..." (encrypted "ERROR" or whatever)

            $payloadToEncrypt = $payload;

            // If payload is null, maybe we encode empty string? or null?
            if ($payloadToEncrypt === null) {
                // Check if meta says error
                if (isset($meta['success']) && $meta['success'] == 'false') {
                    // logic from samples: some have "data": "ERROR" unencrypted? 
                    // Sample: "data": "ERROR", "authTag": ""
                    // Let's defer to what controller sent.
                    // usage: 'payload' => 'ERROR'
                }
            }

            // Encrypt
            $encryptedData = '';
            $authTag = '';

            // Logic: If payload is string 'ERROR', maybe we just pass it as data?
            // But typical success response is encrypted JSON.
            // Typical failed response is encrypted string or "ERROR".

            if ($payload === 'ERROR') {
                $encryptedData = 'ERROR';
                $authTag = '';
            } else {
                try {
                    // If payload is array, json_encode it.
                    // If payload is string, encrypt it directly (e.g. error msg) or json_encode?
                    // Sample success: "data" decrypts to JSON object.
                    // So we should json_encode the payload if it is an array.
                    $plaintext = is_array($payload) ? json_encode($payload) : (string) $payload;

                    if ($plaintext !== "") {
                        $encrypted = $this->encryptionService->encrypt($plaintext);
                        $encryptedData = $encrypted['data'];
                        $authTag = $encrypted['authTag'];
                    }
                } catch (\Exception $e) {
                    $encryptedData = 'ERROR';
                    $authTag = '';
                }
            }

            // Allow override of meta from data if not present (compatibility)
            // But we prefer explicit meta

            $wrapped = [
                'statusCode' => isset($meta['statusCode']) ? (string) $meta['statusCode'] : '200', // Ensure string as per samples usually
                'message' => isset($meta['message']) ? $meta['message'] : 'Success',
                'success' => isset($meta['success']) ? (string) $meta['success'] : 'true',
                'error' => isset($meta['error']) ? $meta['error'] : '',
                'timestamp' => gmdate('D M d Y H:i:s \G\M\T+0000 (\C\o\o\r\d\i\n\a\t\e\d \U\n\i\v\e\r\s\a\l \T\i\m\e)'),
                'data' => $encryptedData,
                'authTag' => $authTag
            ];

            $response->setContent(json_encode($wrapped));
        }

        return $response;
    }

    public function encryptErrorResponse($message)
    {
        try {
            $encrypted = $this->encryptionService->encrypt($message);
            return $encrypted['data'];
        } catch (\Exception $e) {
            return 'ERROR';
        }
    }
}
