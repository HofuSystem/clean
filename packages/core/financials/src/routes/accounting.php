<?php

use Core\Financials\Controllers\AccountingController;
use Core\Financials\Middleware\AccountingAccess;
use Illuminate\Support\Facades\Route;

Route::get('api/v1/accounting/{resource?}', AccountingController::class)
    ->middleware(['throttle:120,1,accounting', AccountingAccess::class])
    ->name('accounting.read');
