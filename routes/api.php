<?php

use App\Http\Controllers\VocabularyController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['message' => 'pong']));

Route::get(uri: '/today', action: [VocabularyController::class, 'today']);
