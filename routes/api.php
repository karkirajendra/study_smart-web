<?php

use Illuminate\Support\Facades\Route;

Route::get('/health-check', fn () => response()->json(['status' => 'OK']));

Route::prefix('v1')->name('api.v1.')->group(function () {
    include base_path('routes/studysmart/api.php');
});
