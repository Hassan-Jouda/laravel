<?php

use App\Http\Controllers\CenterController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\NeedController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/needs', [NeedController::class, 'index'])->name('needs');
Route::post('/needs', [NeedController::class, 'create'])->name('needs.create');
Route::post('/needs/{id}/pledges', [NeedController::class, 'pledge'])->whereNumber('id')->name('needs.pledge');
Route::post('/pledges/{id}', [NeedController::class, 'receive'])->whereNumber('id')->name('needs.receive');

Route::get('/stock', [StockController::class, 'index'])->name('stock');
Route::post('/stock', [StockController::class, 'store'])->name('stock.store');

Route::controller(FamilyController::class)->group(function () {
    Route::get('/field-map', 'map')->name('map');
    Route::post('/field-map', 'locate')->name('map.locate');
    Route::get('/family/{household}', 'show')->name('family.show');
    Route::post('/family/{household}', 'change')->name('family.change');
    Route::get('/family/{household}/qr', 'image')->name('family.qr');
    Route::post('/distribution/{event}/scan', 'scan')->middleware('throttle:40,1')->name('records.scan');
    Route::post('/distribution/{event}/plan/{record}', 'plan')->name('records.plan');
});

Route::get('/center', [CenterController::class, 'index'])->name('center');
Route::post('/center', [CenterController::class, 'store'])->middleware('throttle:15,1')->name('center.store');

Route::get('/insights', [InsightsController::class, 'index'])->name('insights');

Route::get('/security', [SecurityController::class, 'index'])->name('security');
Route::post('/security', [SecurityController::class, 'store'])->middleware('throttle:6,1')->name('security.store');

Route::post('/preferences/activity', [SecurityController::class, 'activity'])->middleware('throttle:10,1')->name('preferences.activity');
Route::view('/preferences', 'field.preferences')->name('preferences');
Route::post('/preferences', [SecurityController::class, 'preferences'])->name('preferences.update');
