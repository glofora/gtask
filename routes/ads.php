<?php

use App\Http\Controllers\AdController;
use Illuminate\Support\Facades\Route;

Route::controller(AdController::class)->name('ads.')->group(function () {
    Route::get('workspaces/{workspace}/plugins', 'index')->middleware(['auth', 'active'])->name('plugins');
    Route::middleware(['auth', 'active'])->prefix('workspaces/{workspace}/ads')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/clients', 'index')->name('clients');
        Route::get('/posts', 'index')->name('posts');
        Route::get('/reports', 'index')->name('reports');
        Route::get('/documentation', 'index')->name('documentation');
        Route::get('/settings', 'index')->name('preferences');
        Route::post('/settings', 'settings')->name('settings');
        Route::patch('/activation', 'activation')->name('activation');
        Route::post('/clients/{client?}', 'save')->name('client');
        Route::post('/clients/{client}/status', 'status')->name('status');
        Route::post('/posts', 'post')->name('post');
        Route::get('/reports/{client}', 'internalReport')->name('report');
        Route::post('/revoke/{client}', 'revoke')->name('revoke');
    });
    Route::get('/ad-report/{client}', 'report')->middleware('signed')->name('share');
    Route::get('/ad-media/{client}/{file}', 'image')->middleware('signed')->name('image');
});
