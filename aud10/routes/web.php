<?php

use App\Http\Controllers\AskController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NearestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AskController::class, 'create'])->name('ask');
Route::post('/', [AskController::class, 'store'])->name('ask.store');

Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');

// JSON for the map in the animated presentation ("Type your own question")
Route::get('/api/nearest', NearestController::class)->name('nearest');
