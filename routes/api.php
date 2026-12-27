<?php

use App\Http\Controllers\OtpController;
use Illuminate\Support\Facades\Route;

Route::post('/otp/send',   [OtpController::class, 'send'])->middleware('throttle:3,1');
Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1');
