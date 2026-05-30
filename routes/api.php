<?php

use App\Http\Controllers\Api\AnalysisController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\CollectionAnalysisController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\Docs\OpenApiSpecController;
use App\Http\Controllers\Api\MeController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

Route::post('/register', RegisterController::class);
Route::post('/login', LoginController::class);

Route::get('/openapi.yaml', OpenApiSpecController::class)
    ->withoutMiddleware([ForceJsonResponse::class])
    ->name('docs.openapi');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', LogoutController::class);

    Route::get('/me', MeController::class);

    Route::get('/analyses', [AnalysisController::class, 'index'])->name('analyses.index');
    Route::post('/analyses', [AnalysisController::class, 'store'])->name('analyses.store');
    Route::get('/analyses/{analysis}', [AnalysisController::class, 'show'])->name('analyses.show');
    Route::delete('/analyses/{analysis}', [AnalysisController::class, 'destroy'])->name('analyses.destroy');
    Route::get('/analyses/{analysis}/image', [AnalysisController::class, 'image'])->name('analyses.image');

    Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
    Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
    Route::get('/collections/{collection}', [CollectionController::class, 'show'])->name('collections.show');
    Route::match(['put', 'patch'], '/collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
    Route::delete('/collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');

    Route::post('/collections/{collection}/analyses/{analysis}', [CollectionAnalysisController::class, 'store'])->name('collections.analyses.attach');
    Route::delete('/collections/{collection}/analyses/{analysis}', [CollectionAnalysisController::class, 'destroy'])->name('collections.analyses.detach');
});
