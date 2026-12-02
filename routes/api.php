<?php

use App\Http\Controllers\ApiAccessController;
use App\Http\Controllers\ApiCatalogueController;
use App\Http\Middleware\RequireApiToken;
use Illuminate\Support\Facades\Route;

Route::post('/login', [ApiAccessController::class, 'login'])->middleware('throttle:account-login')->name('api.login');
Route::get('/courses', [ApiCatalogueController::class, 'courses'])->middleware('throttle:account-api')->name('api.courses');
Route::get('/notices', [ApiCatalogueController::class, 'notices'])->middleware('throttle:account-api')->name('api.notices');
Route::middleware(['throttle:account-api', RequireApiToken::class])->group(function (): void {
    Route::get('/me', [ApiAccessController::class, 'me'])->name('api.me');
    Route::delete('/token', [ApiAccessController::class, 'revoke'])->name('api.token.revoke');
});
Route::get('/admin/stats', [ApiAccessController::class, 'stats'])
    ->middleware(['throttle:account-api', RequireApiToken::class.':office,stats.read'])->name('api.office.stats');
Route::get('/admin/applications', [ApiCatalogueController::class, 'applications'])
    ->middleware(['throttle:account-api', RequireApiToken::class.':office,applications.read'])->name('api.office.applications');
