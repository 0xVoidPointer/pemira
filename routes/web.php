<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return 'Hai this is developer';
});

Route::get('/docs', fn () => view('openapi'));
