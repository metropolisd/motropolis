<?php

use App\Http\Controllers\CityController;
use App\Http\Controllers\QualityOfLifeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CityController::class, 'index'])->name('city.index');

Route::post('/quality-of-life/assignment', [QualityOfLifeController::class, 'calculateAssignment'])
    ->name('quality-of-life.assignment');
