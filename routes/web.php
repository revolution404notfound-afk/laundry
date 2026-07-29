<?php

use App\Http\Controllers\BatchActionController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PredictionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/dataset', [PageController::class, 'dataset'])->name('dataset');
Route::post('/dataset/upload', [DatasetController::class, 'store'])->name('dataset.upload');
Route::post('/dataset/{batch}/process-local', [BatchActionController::class, 'processLocal'])->name('dataset.process-local');
Route::post('/dataset/{batch}/clear-results', [BatchActionController::class, 'clearResults'])->name('dataset.clear-results');
Route::get('/preprocessing', [PageController::class, 'preprocessing'])->name('preprocessing');
Route::get('/hasil', [PageController::class, 'results'])->name('results');
Route::get('/hasil/{batch}/snapshot', [PageController::class, 'resultsSnapshot'])->name('results.snapshot');
Route::get('/hasil/{batch}/laporan', [BatchActionController::class, 'exportReport'])->name('results.export.report');
Route::get('/hasil/{batch}/export/pdf', [BatchActionController::class, 'exportPdf'])->name('results.export.pdf');
Route::get('/hasil/{batch}/export/excel', [BatchActionController::class, 'exportExcel'])->name('results.export.excel');
Route::get('/hasil/{batch}/export/csv', [BatchActionController::class, 'exportCsv'])->name('results.export.csv');
Route::get('/prediksi', [PageController::class, 'prediction'])->name('prediction');
Route::post('/prediksi', [PredictionController::class, 'store'])->name('prediction.store');
