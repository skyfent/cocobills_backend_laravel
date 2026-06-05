<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Get all users
     */
    public function users(Request $request)
    {
        try {
            $users = DB::table('users')
                ->select('id', 'name', 'email', 'phone', 'created_at')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'users' => $users,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all transactions
     */
    public function transactions(Request $request)
    {
        try {
            $transactions = DB::table('transactions')
                ->join('users', 'transactions.user_id', '=', 'users.id')
                ->select(
                    'transactions.id',
                    'transactions.reference',
                    'transactions.category',
                    'transactions.provider',
                    'transactions.amount',
                    'transactions.status',
                    'transactions.created_at',
                    'users.name',
                    'users.email'
                )
                ->paginate(20);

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

    /**
     * Process refund for a transaction
     */
    public function refund(Request $request, $reference)
    {
        try {
            $validated = $request->validate([
                'reason' => 'required|string',
            ]);

            $transaction = DB::table('transactions')
                ->where('reference', $reference)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found',
                ], 404);
            }

            if ($transaction->status !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Can only refund completed transactions',
                ], 400);
            }

            // Update transaction status
            DB::table('transactions')
                ->where('reference', $reference)
                ->update([
                    'status' => 'refunded',
                    'updated_at' => now(),
                ]);

            // Create refund record
            DB::table('refunds')->insert([
                'transaction_id' => $transaction->id,
                'amount' => $transaction->amount,
                'reason' => $validated['reason'],
                'status' => 'processed',
                'created_at' => now(),
            ]);

            // Refund to wallet
            DB::table('wallets')
                ->where('user_id', $transaction->user_id)
                ->increment('balance', $transaction->amount);

            return response()->json([
                'success' => true,
                'message' => 'Refund processed successfully',
                'reference' => $reference,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process refund: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get failed jobs
     */
    public function failedJobs(Request $request)
    {
        try {
            $failedJobs = DB::table('failed_jobs')
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'failed_jobs' => $failedJobs,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch failed jobs: ' . $e->getMessage(),
            ], 500);
        }
    }
}
