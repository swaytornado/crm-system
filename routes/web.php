<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return response()->json([
        'status' => 'API working'
    ]);
})->name('home');

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    // CRM Dashboard
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // CRM Routes (will be handled by React Router)
    Route::get('/crm/{any}', function () {
        return Inertia::render('CrmApp');
    })->where('any', '.*')->name('crm');
});
