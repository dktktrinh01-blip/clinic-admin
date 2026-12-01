<?php

use App\Http\Controllers\DataApi\DocumentDataController;
use App\Http\Controllers\DataApi\RecipientDataController;
use App\Http\Controllers\DataApi\SummaryController;
use App\Http\Controllers\DataApi\TaskCommandController;
use App\Http\Controllers\DataApi\TaskDataController;
use Illuminate\Support\Facades\Route;

// Data API v1 – khuôn infra/conventions DATA-API.md (package infra/data-api). Token riêng từng bên gọi + scope.
Route::prefix('data/v1')->middleware('data-api')->group(function (): void {
    Route::get('tasks', [TaskDataController::class, 'index'])->middleware('data-api.scope:read:tasks');
    Route::get('documents', [DocumentDataController::class, 'index'])->middleware('data-api.scope:read:documents');
    Route::get('recipients', [RecipientDataController::class, 'index'])->middleware('data-api.scope:read:recipients');

    Route::post('commands/tasks.ack', [TaskCommandController::class, 'ack'])->middleware('data-api.scope:write:tasks.ack');
    Route::post('commands/tasks.done', [TaskCommandController::class, 'done'])->middleware('data-api.scope:write:tasks.done');
    Route::post('commands/tasks.snooze', [TaskCommandController::class, 'snooze'])->middleware('data-api.scope:write:tasks.snooze');

    Route::post('summaries', [SummaryController::class, 'store'])->middleware('data-api.scope:write:summaries');
});
