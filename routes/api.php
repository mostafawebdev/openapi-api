<?php

use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])
    ->middleware('throttle:tokens')
    ->name('api.tokens.store');

Route::middleware(['api.token', 'throttle:api'])->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])->name('api.projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('api.projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('api.projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('api.projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('api.projects.destroy');

    Route::get('/projects/{project}/tasks', [TaskController::class, 'index'])->name('api.tasks.index');
    Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])->name('api.tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('api.tasks.show');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('api.tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('api.tasks.destroy');
});
