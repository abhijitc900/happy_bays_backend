<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WorkOrderLinkController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/work-order/{token}', [WorkOrderLinkController::class, 'show'])
    ->name('work-order.show')
    ->where('token', '[A-Za-z0-9]{40}');

Route::post('/work-order/{token}', [WorkOrderLinkController::class, 'submit'])
    ->name('work-order.submit')
    ->where('token', '[A-Za-z0-9]{40}');
