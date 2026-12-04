<?php

use App\Http\Controllers\Api\V1\BodyFatLogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Body Fat
|--------------------------------------------------------------------------
*/

Route::get('/body-fat-logs', [
    BodyFatLogController::class,
    'index',
]);

Route::post('/body-fat-logs', [
    BodyFatLogController::class,
    'store',
]);

Route::get('/body-fat-logs/{bodyFatLog}', [
    BodyFatLogController::class,
    'show',
])->whereNumber('bodyFatLog');

Route::put('/body-fat-logs/{bodyFatLog}', [
    BodyFatLogController::class,
    'update',
])->whereNumber('bodyFatLog');

Route::delete('/body-fat-logs/{bodyFatLog}', [
    BodyFatLogController::class,
    'destroy',
])->whereNumber('bodyFatLog');
