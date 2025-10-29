<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\BalanceController;




Route::prefix('v1')->group(function () {

    // GET /api/v1/balance/{user}
    Route::get('/balance/{user:id}', [BalanceController::class, 'getBalance']);

    // POST /api/v1/deposit
    Route::post('/deposit', [BalanceController::class, 'deposit']);

    // POST /api/v1/withdraw
    Route::post('/withdraw', [BalanceController::class, 'withdraw']);

    // POST /api/v1/transfer
    Route::post('/transfer', [BalanceController::class, 'transfer']);
});


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});