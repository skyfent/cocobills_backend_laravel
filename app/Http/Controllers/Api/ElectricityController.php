<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ElectricityController extends Controller
{
    // Simple meter lookup that returns simulated data
    public function lookup(Request $request)
    {
        $meter = $request->query('meter');
        if (!$meter) {
            return response()->json(['success' => false, 'message' => 'Missing meter number'], 400);
        }

        // First, check the `orders` table (common in this project)
        $candidates = ['orders', 'coco_meters', 'meters', 'prepaid_meters', 'customer_meters', 'coco_customers'];
        foreach ($candidates as $table) {
            if (Schema::hasTable($table)) {
                try {
                    // try several common column names for the meter identifier
                    $row = DB::table($table)
                        ->where('uid', $meter)
                        ->orWhere('refid', $meter)
                        ->orWhere('transid', $meter)
                        ->orWhere('meter', $meter)
                        ->first();
                    if ($row) {
                        // attempt to map common fields
                        $name = $row->customerName ?? $row->customer_name ?? $row->name ?? null;
                        $tariff = $row->uidtariff ?? $row->tariff ?? $row->plan ?? null;

                        return response()->json([
                            'meter' => $meter,
                            'customerName' => $name ?? 'Unknown',
                            'tariff' => $tariff ?? 'R1',
                            'valid' => true,
                        ], 200);
                    }
                } catch (\Exception $e) {
                    Log::warning('Electricity lookup DB error: ' . $e->getMessage());
                }
            }
        }

        // Fallback simulated record
        $data = [
            'meter' => $meter,
            'customerName' => 'Demo Customer',
            'tariff' => 'R1',
            'valid' => true,
        ];

        return response()->json($data, 200);
    }

    // Simulated charge endpoint — in production integrate with payment and meter vendor
    public function charge(Request $request)
    {
        $request->validate([
            'meter' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'customerName' => 'sometimes|string',
            'email' => 'sometimes|email',
            'phoneno' => 'sometimes|string',
        ]);

        $meter = $request->input('meter');
        $amount = $request->input('amount');
        $customerName = $request->input('customerName', null);
        $email = $request->input('email', null);
        $phoneno = $request->input('phoneno', null);

        // Generate a transaction id / reference
        $tx = 'TX' . time() . rand(100, 999);

        // Insert an orders row if table exists
        if (Schema::hasTable('orders')) {
            try {
                DB::table('orders')->insert([
                    'transid' => $tx,
                    'uid' => $meter,
                    'customerName' => $customerName,
                    'email' => $email,
                    'phoneno' => $phoneno,
                    'product' => 'electricity',
                    'amount' => $amount,
                    'status' => 'pending',
                    'created' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to insert order row: ' . $e->getMessage());
            }
        }

        // If Flutterwave keys exist, try to create a payment
        $flw_secret = env('FLW_SECRET_KEY') ?: env('FLUTTERWAVE_SECRET');
        $flw_redirect = env('FLW_REDIRECT_URL') ?: null;
        if ($flw_secret) {
            try {
                $payload = [
                    'tx_ref' => $tx,
                    'amount' => (string)$amount,
                    'currency' => 'NGN',
                    'redirect_url' => $flw_redirect ?? url('/electricity/confirmation'),
                    'customer' => [
                        'email' => $email ?? 'no-reply@example.com',
                        'phonenumber' => $phoneno ?? '',
                        'name' => $customerName ?? 'Customer',
                    ],
                    'customizations' => [
                        'title' => 'CocoBills Electricity Purchase',
                        'description' => "Payment for meter {$meter}",
                    ],
                ];

                $res = Http::withToken($flw_secret)
                    ->post('https://api.flutterwave.com/v3/payments', $payload);

                if ($res->ok()) {
                    $body = $res->json();
                    // Return the provider response so frontend can redirect
                    return response()->json([
                        'success' => true,
                        'tx' => $tx,
                        'provider' => 'flutterwave',
                        'provider_response' => $body,
                    ], 200);
                }
            } catch (\Exception $e) {
                Log::warning('Flutterwave create payment error: ' . $e->getMessage());
            }
        }

        // Fallback: immediate simulated success
        return response()->json([
            'success' => true,
            'tx' => $tx,
            'meter' => $meter,
            'amount' => $amount,
            'provider' => 'simulated',
        ], 200);
    }
}
