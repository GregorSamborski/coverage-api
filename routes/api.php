<?php

use App\Http\Controllers\Api\V1\AreaCoverageController;
use App\Http\Controllers\Api\V1\CoverageController;
use App\Http\Controllers\Api\V1\MobileCoverageController;
use App\Http\Controllers\Api\V1\PostcodeController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/postcodes/{postcode}', [PostcodeController::class, 'show'])
    ->name('postcodes.show');

Route::get('/v1/coverage/areas', AreaCoverageController::class)
    ->name('coverage.areas');

Route::get('/v1/coverage/{postcode}', [CoverageController::class, 'show'])
    ->name('coverage.show');

Route::get('/v1/coverage/mobile/{postcode}', [MobileCoverageController::class, 'show'])
    ->name('coverage.mopbile.show');


