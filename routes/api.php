<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PromoController;

Route::post('/promo/claim', [PromoController::class, 'claim']);
Route::get('/promo/history', [PromoController::class, 'history']);
Route::patch('/promo/{claimId}/revoke', [PromoController::class, 'revoke']);