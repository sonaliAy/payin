<?php

namespace App\Jobs;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\PayinEncryptionService;
use Exception;

class SendMerchantCallback implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $transaction;
    protected $callbackUrl;

    public function __construct(Transaction $transaction, $callbackUrl)
    {
        $this->transaction = $transaction;
        $this->callbackUrl = $callbackUrl;
    }

    public function handle(PayinEncryptionService $encryptionService): void
    {
        // Prepare Callback Data
        // Key	Description	Possible Values/Example
        // upiId	Customer payer upi/VPA	9876543210@ybl
        // customerName	Baing name of the customer	Dinesh
        // amount	Transaction amount	1.00
        // transactionId	Unique transaction id of the transaction	FNTXN9834783748343
        // custRefNo	Utr of the transaction	320111784500
        // upiTxnId	Upi transaction id of the customer	FIP9274624768374622827243443
        // orderId	Unique id of the transaction	FN794782758288246
        // txnTime	Transaction updated time	TIME
        // txnStatus	Status of the transaction	SUCCESS/ FAILED/INITIATED/EXPIRED/TAMPERED/DEEMED
        // mcc	Mcc Code of The merchant	4 digit numeric
        // refId	Merchant Unique Ref number	alphanumeric and hyphens

        $data = [
            "upiId" => $this->transaction->upi_id ?? "NA",
            "customerName" => $this->transaction->customer_name ?? "NA",
            "mcc" => $this->transaction->mcc ?? "0000",
            "amount" => number_format($this->transaction->amount, 2, '.', ''),
            "custRefNo" => $this->transaction->cust_ref_no ?? "NA",
            "transactionId" => $this->transaction->transaction_id,
            "orderId" => $this->transaction->order_id,
            "upiTxnId" => $this->transaction->upi_txn_id ?? "NA",
            "refId" => $this->transaction->ref_id,
            "txnTime" => $this->transaction->txn_time ?? now()->format('Y-m-d H:i:s'),
            "txnStatus" => $this->transaction->status
        ];

        // Format is Encrypted JSON?
        // "Sample Request In Encryption : { data: ..., authTag: ... }"

        try {
            // Encrypt
            // NOTE: We reused PayinEncryptionService. 
            // BUT: Does the merchant have the SAME KEY? 
            // Usually, there's a specific merchant key. 
            // For this implementation, we assume ONE shared key (SAAS style) or we'd fetch merchant key from DB.
            // Using system key for now as per `PayinEncryptionService`.

            $encrypted = $encryptionService->encrypt($data);

            $payload = [
                'data' => $encrypted['data'],
                'authTag' => $encrypted['authTag']
            ];

            $response = Http::post($this->callbackUrl, $payload);

            if ($response->successful()) {
                Log::info("Callback sent for TX: {$this->transaction->transaction_id}");
            } else {
                Log::error("Callback failed for TX: {$this->transaction->transaction_id}. Status: {$response->status()}");
            }
        } catch (Exception $e) {
            Log::error("Callback Exception for TX: {$this->transaction->transaction_id}: " . $e->getMessage());
        }
    }
}
