<?php

use Core\Financials\Controllers\AccountingController;
use Core\Financials\Controllers\AccountingDocsController;
use Core\Financials\Middleware\AccountingAccess;
use Illuminate\Support\Facades\Route;

Route::get('api/v1/accounting/{resource?}', AccountingController::class)
    ->middleware(['throttle:120,1,accounting', AccountingAccess::class])
    ->name('accounting.read');

Route::get('accounting/docs', [AccountingDocsController::class, 'show'])->name('accounting.docs');
Route::get('accounting/docs/download/{file}', [AccountingDocsController::class, 'download'])
    ->whereIn('file', ['postman', 'openapi', 'dictionary'])
    ->name('accounting.docs.download');
