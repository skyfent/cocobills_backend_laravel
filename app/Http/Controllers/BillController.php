<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BillController extends Controller
{
    /**
     * Get all bill categories
     */
    public function categories()
    {
        try {
            $categories = DB::table('coco_categories')
                ->select('id', 'category', 'categoryName', 'active')
                ->get();

            return response()->json([
                'success' => true,
                'categories' => $categories,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch categories: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get providers for a specific category
     */
    public function providers($category)
    {
        try {
            $providers = DB::table('coco_provider')
                ->where('category', $category)
                ->select('id', 'provider', 'providerName', 'providerCat', 'active')
                ->get();

            return response()->json([
                'success' => true,
                'category' => $category,
                'providers' => $providers,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch providers: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get billing rates
     */
    public function rates()
    {
        try {
            $rates = DB::table('coco_rates')
                ->select('id', 'provider', 'bundle', 'amount', 'status')
                ->get();

            return response()->json([
                'success' => true,
                'rates' => $rates,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch rates: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get promotional banners
     */
    public function banners()
    {
        try {
            $banners = DB::table('coco_banners')
                ->where('active', 1)
                ->select('id', 'title', 'image', 'link', 'active')
                ->get();

            return response()->json([
                'success' => true,
                'banners' => $banners,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch banners: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify electricity meter
     */
    public function verifyMeter(Request $request)
    {
        try {
            $validated = $request->validate([
                'meter' => 'required|string',
                'provider' => 'required|string',
            ]);

            // Call electricity verification endpoint
            $response = Http::get('https://api.electricityvendor.com/verify', [
                'meter' => $validated['meter'],
                'provider' => $validated['provider'],
            ]);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify meter: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify cable/DStv subscription
     */
    public function verifyCable(Request $request)
    {
        try {
            $validated = $request->validate([
                'smartcard' => 'required|string',
                'provider' => 'required|string',
            ]);

            // Call cable verification endpoint
            $response = Http::get('https://api.cablevendor.com/verify', [
                'smartcard' => $validated['smartcard'],
                'provider' => $validated['provider'],
            ]);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify cable: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify phone number for airtime/data
     */
    public function verifyPhone(Request $request)
    {
        try {
            $validated = $request->validate([
                'phone' => 'required|string',
                'provider' => 'required|string',
            ]);

            // Verify phone is valid Nigerian number
            if (!preg_match('/^(0|\+234)\d{10}$/', $validated['phone'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid phone number format',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'phone' => $validated['phone'],
                'provider' => $validated['provider'],
                'valid' => true,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify phone: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process bill payment
     */
    public function pay(Request $request)
    {
        try {
            $validated = $request->validate([
                'category' => 'required|string',
                'provider' => 'required|string',
                'reference' => 'required|string',
                'amount' => 'required|numeric|min:0.01',
            ]);

            // Create transaction record
            $transaction = DB::table('transactions')->insertGetId([
                'user_id' => $request->user()->id,
                'category' => $validated['category'],
                'provider' => $validated['provider'],
                'reference' => $validated['reference'],
                'amount' => $validated['amount'],
                'status' => 'pending',
                'created_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment processed',
                'transaction_id' => $transaction,
                'reference' => $validated['reference'],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user transaction history
     */
    public function transactions(Request $request)
    {
        try {
            $transactions = DB::table('transactions')
                ->where('user_id', $request->user()->id)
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

    /**
     * Get single transaction details
     */
    public function singleTransaction(Request $request, $reference)
    {
        try {
            $transaction = DB::table('transactions')
                ->where('reference', $reference)
                ->where('user_id', $request->user()->id)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'transaction' => $transaction,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch transaction: ' . $e->getMessage(),
            ], 500);
        }
    }
}
