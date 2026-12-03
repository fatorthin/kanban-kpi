<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\TaskReferenceController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::get('/user', [AuthController::class, 'me'])->name('api.user');

    Route::apiResource('task-references', TaskReferenceController::class)
        ->names('api.task-references');

    Route::post('/clients/{id}/restore', [ClientController::class, 'restore'])
        ->whereNumber('id')
        ->name('api.clients.restore');

    Route::apiResource('clients', ClientController::class)
        ->names('api.clients');
});
