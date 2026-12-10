<?php

use App\Http\Controllers\ApplicationViewController;
use Illuminate\Support\Facades\Route;

Route::post('/application-views', [ApplicationViewController::class, 'confirm'])
    ->middleware('throttle:120,1')->name('application-views.confirm');
