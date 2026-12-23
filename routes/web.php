<?php

use App\Http\Controllers\BankController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/banks', [BankController::class, 'index'])->name('banks.index');
