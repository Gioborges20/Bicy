<?php

use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ProductionOrderController;
use App\Http\Controllers\ProductionScheduleController;
use App\Http\Controllers\ProductionSequenceController;
use Illuminate\Support\Facades\Route;

Route::get('/planning', PlanningController::class);
Route::get('/production-schedule', ProductionScheduleController::class);
Route::post('/customer-orders', [CustomerOrderController::class, 'store']);
Route::post('/production-orders', [ProductionOrderController::class, 'store']);
Route::put('/production-orders/{id}', [ProductionOrderController::class, 'update'])->whereNumber('id');
Route::put('/production-sequence', ProductionSequenceController::class);
