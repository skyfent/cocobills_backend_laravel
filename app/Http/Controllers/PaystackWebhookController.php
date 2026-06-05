<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaystackWebhookController extends Controller
{
    /**
     * Handle Paystack webhook
     */
    public function handle(Request $request)
    {
        try {
            // Verify webhook signature
            $signature = $request->header('X-Paystack-Signature');
            $body = $request->getContent();
            $hash = hash_hmac('sha512', $body, config('paystack.secret_key'));

            if ($hash !== $signature) {
                Log::warning('Invalid Paystack webhook signature');
                return response()->json(['success' => false], 401);
            }

            $event = $request->input('event');
            $data = $request->input('data');

            if ($event === 'charge.success') {
                // Update transaction status
                DB::table('transactions')
                    ->where('reference', $data['reference'])
                    ->update([
                        'status' => 'completed',
                        'updated_at' => now(),
                    ]);

                // Update wallet balance if it's a wallet funding
                if (isset($data['metadata']['type']) && $data['metadata']['type'] === 'wallet_fund') {
                    DB::table('wallets')
                        ->where('user_id', $data['metadata']['user_id'])
                        ->increment('balance', $data['amount'] / 100);

                    DB::table('wallet_transactions')
                        ->where('reference', $data['reference'])
                        ->update([
                            'status' => 'completed',
                            'updated_at' => now(),
                        ]);
                }
            } elseif ($event === 'charge.failed') {
                // Update transaction status
                DB::table('transactions')
                    ->where('reference', $data['reference'])
                    ->update([
                        'status' => 'failed',
                        'updated_at' => now(),
                    ]);
            }

            Log::info('Paystack webhook processed: ' . $event);

            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            Log::error('Paystack webhook error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
