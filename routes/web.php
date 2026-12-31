<?php

use App\Http\Controllers\DiscoveryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DiscoveryController::class, 'home'])->name('home');
Route::get('/explore', [DiscoveryController::class, 'index'])->name('explore');
Route::get('/shoots/{package:slug}', [DiscoveryController::class, 'show'])->name('package');
Route::get('/photos/{photo}', [DiscoveryController::class, 'image'])->name('photo');
