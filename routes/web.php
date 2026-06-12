<?php

use Illuminate\Support\Facades\Route;

// SPA catch-all (exclude admin panel routes)
//Route::get('/{any}', function () {
//    return view('entry');
//})->where('any', '^(?!admin).*$');

Route::get('/', function () {
    return "Hai this is developer";
});

Route::get('/docs', fn () => view('openapi'));
