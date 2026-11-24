<?php

use App\Http\Controllers\Api\V1\PostcodeController;
use App\Http\Controllers\Api\V1\CoverageController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/postcodes/{postcode}', [PostcodeController::class, 'show'])
    ->name('postcodes.show');

Route::get('/v1/coverage/{postcode}', [CoverageController::class, 'show'])
    ->name('coverage.show');


