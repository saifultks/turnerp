<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('apikey')->prefix('v1')->group(function () {
    Route::get('/ping', [ApiController::class, 'ping']);
    Route::get('/products', [ApiController::class, 'products']);
    Route::post('/orders', [ApiController::class, 'storeOrder']);
});
