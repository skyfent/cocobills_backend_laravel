<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;


class UtilityController extends Controller
{
    // Replaces the placeholder endpoint for Next.js dropdowns
    public function getActiveCategories()
    {
        $categories = DB::table('coco_categories')
            ->where('active', 1)
            ->select('category', 'categoryName')
            ->get();

        return response()->json($categories, 200);
    }

    // Handles user validation pipeline routing
    public function validatePhone(Request $request)
    {
        try {
            // 1. Validate incoming request data
            $request->validate([
                'category'  => 'required|string',
                'phone' => 'required|string|min:11|max:11',
            ]);

            // 2. Extract inputs
            $category = $request->input('category');
            $phone    = $request->input('phone');

            // 3. Query the database
            $userExists = DB::table('users')
                ->where('customer_phoneno', $phone)
                ->exists();

            // 4. Return successful JSON response
            return response()->json([
                'success'  => true,
                'valid'    => $userExists,
                'category' => $category,
                'phone'    => $phone,
            ], 200);

        } catch (Exception $e) {
            // 5. Catch any unexpected database or system errors
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
                'error'   => $e->getMessage()
            ], 500);
        }


    }
}