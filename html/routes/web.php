<?php

use App\Http\Controllers\OpenApiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/api-docs', function () {
    return view('swagger');
});

Route::get('openapi.json', [OpenApiController::class, 'generate']);
