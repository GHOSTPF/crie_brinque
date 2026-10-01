<?php

use Illuminate\Support\Facades\Route;

/*
| A interface é servida pelo frontend React (Vite). O backend expõe apenas a
| API REST em /api; esta rota apenas identifica o serviço.
*/
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api'),
    'status' => 'ok',
]));
