<?php

namespace App\Domain\Mpesa\Actions;

use App\Domain\Wallet\Actions\CreditWallet;
use App\Domain\Wallet\DTOs\TransactionDTO;
use App\Models\MpesaTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HandleB2cResult
{
    public function __construct(private readonly CreditWallet $creditWallet) {}

    public function execute(array $payload): void
    {
        $result = $payload['Result'] ?? [];

        $conversationId = $result['ConversationID'] ?? null;
        $resultCode     = $result['ResultCode'] ?? -1;
        $receipt        = $result['ResultParameters']['ResultParameter'] ?? [];

        $receiptNumber = collect($receipt)
            ->firstWhere('Key', 'TransactionReceipt')['Value'] ?? null;

        $mpesaTx = MpesaTransaction::where('merchant_request_id', $conversationId)->first();

        if (! $mpesaTx) {
            Log::warning('B2C result for unknown transaction', ['conversation_id' => $conversationId]);
            return;
        }

        if ($mpesaTx->status !== 'pending') {
            return;
        }

        DB::transaction(function () use ($mpesaTx, $resultCode, $receiptNumber) {
            $mpesaTx->update([
                'status'        => $resultCode === 0 ? 'success' : 'failed',
                'mpesa_receipt' => $receiptNumber,
                'raw_callback'  => $payload,
            ]);

            if ($resultCode !== 0) {
                Log::error('B2C payout failed — refunding wallet', [
                    'mpesa_tx_id' => $mpesaTx->id,
                    'result_code' => $resultCode,
                ]);

                $this->creditWallet->execute(new TransactionDTO(
                    wallet:      $mpesaTx->user->wallet,
                    type:        'refund',
                    amount:      $mpesaTx->amount,
                    reference:   'b2c_failed_refund_' . $mpesaTx->id . '_' . uniqid(),
                    description: "Refund for failed B2C payout (MPESA result code: {$resultCode})",
                ));

                $mpesaTx->update(['status' => 'refunded']);
            }
        });
    }
}