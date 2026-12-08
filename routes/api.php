<?php

use App\Http\Controllers\Api\V1\IntegrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('health', [IntegrationController::class, 'health'])->name('health');

    Route::prefix('integration')
        ->name('integration.')
        ->middleware('siakre.integration')
        ->group(function (): void {
            Route::get('access-check', [IntegrationController::class, 'accessCheck'])->name('access-check');
            Route::get('readiness-summary', [IntegrationController::class, 'readinessSummary'])->name('readiness-summary');
            Route::post('webhooks/user-sync', [IntegrationController::class, 'syncUserWebhook'])->name('webhooks.user-sync');
        });
});
