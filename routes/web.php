<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransactionController;

Route::get('/', function () {
    return redirect('/admin');
});

// Transaction routes
Route::get('/transactions/{transaction}/print', [TransactionController::class, 'print'])->name('transactions.print');
