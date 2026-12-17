<?php

use App\Http\Controllers\BucketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BucketController::class, 'index'])->name('buckets.index');
Route::post('/buckets', [BucketController::class, 'storeBucket'])->name('buckets.store');
Route::delete('/buckets/{bucket}', [BucketController::class, 'destroyBucket'])->name('buckets.destroy');

Route::post('/buckets/{bucket}/folders', [BucketController::class, 'storeFolder'])->name('folders.store');
Route::delete('/folders/{folder}', [BucketController::class, 'destroyFolder'])->name('folders.destroy');

Route::post('/buckets/{bucket}/upload', [BucketController::class, 'uploadFile'])->name('files.upload');
Route::get('/files/{file}/preview', [BucketController::class, 'previewFile'])->name('files.preview');
Route::get('/files/{file}/download', [BucketController::class, 'downloadFile'])->name('files.download');
Route::delete('/files/{file}', [BucketController::class, 'destroyFile'])->name('files.destroy');
