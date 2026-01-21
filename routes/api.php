<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Address Mapper Routes (Legacy)
Route::prefix('address-mapper')->group(function () {
    Route::get('/health', [\App\Http\Controllers\AddressMapperController::class, 'health']);
    Route::post('/map', [\App\Http\Controllers\AddressMapperController::class, 'mapAddress']);
});

// Area Resolver Routes (New Pipeline)
Route::prefix('resolve-area')->group(function () {
    Route::post('/', [\App\Http\Controllers\AreaResolverController::class, 'resolve']);
    Route::post('/batch', [\App\Http\Controllers\AreaResolverController::class, 'resolveBatch']);
});
