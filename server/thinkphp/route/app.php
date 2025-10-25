<?php

use think\facade\Route;
use app\controller\PaypalController;

Route::controller(PaypalController::class)->group(function () {
    Route::get('/paypal-api/auth/browser-safe-client-token', 'browserSafeClientToken');
    Route::post('/paypal-api/checkout/orders/create', 'createOrder');
    Route::post('/paypal-api/checkout/orders/create-with-sample-data', 'createOrderWithSampleData');
    Route::post('/paypal-api/checkout/orders/<orderId>/capture', 'captureOrder');
    Route::post('/paypal-api/vault/setup-token/create', 'createSetupTokenWithSampleDataForPayPal');
    Route::post('/paypal-api/vault/payment-token/create', 'createPaymentToken');
});
