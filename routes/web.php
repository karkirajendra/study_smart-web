<?php

use App\Http\Controllers\StudySmart\Web\HomeController;
use Illuminate\Support\Facades\Route;

require base_path('routes/studysmart/web.php');

Route::get('/', HomeController::class)->name('home');
Route::get('/faq', \App\Http\Controllers\StudySmart\Web\FaqController::class)->name('faq');
