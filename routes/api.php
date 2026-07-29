<?php

use App\Http\Controllers\Api\ColabController;
use Illuminate\Support\Facades\Route;

Route::get('/colab/batches', [ColabController::class, 'batches']);
Route::get('/colab/batches/{batch}/dataset', [ColabController::class, 'dataset']);
Route::post('/colab/batches/{batch}/results', [ColabController::class, 'storeResults']);
Route::post('/colab/predict', [ColabController::class, 'predict']);
