<?php

use App\Http\Controllers\Api\V1\FoodDatabaseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Food Database Proxy (Open Food Facts / USDA / BLS)
|--------------------------------------------------------------------------
*/

Route::get('/food-database/search', [
    FoodDatabaseController::class,
    'search',
]);

Route::get('/food-database/barcode/{code}', [
    FoodDatabaseController::class,
    'barcode',
])->where('code', '[0-9]+');
