<?php

use Illuminate\Support\Facades\Route;

Route::get('/_sample/ping', function () {
    return 'sample-pong';
})->name('sample.ping');
