<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UtilityController;

Route::get('/categories/active', [UtilityController::class, 'getActiveCategories']);
Route::post('/user/validate-phone', [UtilityController::class, 'validatePhone']);