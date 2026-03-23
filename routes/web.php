<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/reservations/new', function () {
    return view('reservations.create');
})->name('reservations.create');

Route::get('/occupancy', function () {
    return view('occupancy.index');
})->name('occupancy.index');
