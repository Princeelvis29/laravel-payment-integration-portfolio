<?php
use App\Http\Controllers\PaymentController;
use App\Http\Middleware\LocalDemoOnly;
use Illuminate\Support\Facades\Route;
Route::middleware(LocalDemoOnly::class)->group(function(){
    Route::get('/',[PaymentController::class,'index'])->name('payments.index');
    Route::post('/payments',[PaymentController::class,'store'])->name('payments.store');
    Route::post('/payments/{payment}/simulate',[PaymentController::class,'simulate'])->name('payments.simulate');
    Route::post('/webhooks/demo',[PaymentController::class,'webhook'])->middleware('throttle:120,1')->name('webhooks.demo');
});
