<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['name' => 'Bumpa Achievements & Cashback API', 'status' => 'ok']);
});

// Test helper -- not part of the brief's required endpoints, but needed to
// create users with the bank details a real Paystack payout requires.
Route::post('/users', [UserController::class, 'store']);

// Test helper -- drives the whole achievement -> badge -> payout chain.
Route::post('/users/{user}/purchases', [PurchaseController::class, 'store']);

// The endpoint required by the assessment brief.
Route::get('/users/{user}/achievements', [AchievementController::class, 'index']);
