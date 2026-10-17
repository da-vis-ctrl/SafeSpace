<?php

use Illuminate\Support\Facades\Route;

// Home page: the first page every visitor sees.
Route::view('/', 'home')->name('home');
