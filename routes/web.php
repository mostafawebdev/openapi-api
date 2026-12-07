<?php

use App\Http\Controllers\DocsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DocsController::class, 'index'])->name('docs');
Route::get('/openapi.json', [DocsController::class, 'spec'])->name('docs.spec');
