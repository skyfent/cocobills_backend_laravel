<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    /**
     * Get wallet information
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            $wallet = DB::table('wallets')
                ->where('user_id', $user->id)
                ->first();

            if (!$wallet) {
                // Create wallet if not exists
                DB::table('wallets')->insert([
                    'user_id' => $user->id,
                    'balance' => 0,
                    'created_at' => now(),
                ]);

                $wallet = (object)[
                    'user_id' => $user->id,
                    'balance' => 0,
                ];
            }

            return response()->json([
                'success' => true,
                'wallet' => $wallet,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch wallet: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fund wallet
     */
    public function fund(Request $request)
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'payment_method' => 'required|string',
            ]);

            $user = $request->user();

            // Create funding transaction
            $transaction = DB::table('wallet_transactions')->insertGetId([
                'user_id' => $user->id,
                'type' => 'credit',
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'status' => 'pending',
                'reference' => 'WL' . time() . rand(1000, 9999),
                'created_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Wallet funding initiated',
                'transaction_id' => $transaction,
                'amount' => $validated['amount'],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fund wallet: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get wallet transactions
     */
    public function transactions(Request $request)
    {
        try {
            $user = $request->user();

            $transactions = DB::table('wallet_transactions')
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'transactions' => $transactions,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch transactions: ' . $e->getMessage(),
            ], 500);
        }
    }
}
