<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\IaController;
use App\Http\Controllers\LoaController;
use App\Http\Controllers\MoaController;
use App\Http\Controllers\PesertaController;
use App\Http\Controllers\SuratController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/loa', [LoaController::class, 'store']);
    Route::get('/loa', [LoaController::class, 'index']);

    // MoA Routes (User)
    Route::post('/moa', [MoaController::class, 'store']);
    Route::get('/moa', [MoaController::class, 'index']);
    Route::get('/moa/{id}/download/{type?}', [MoaController::class, 'download']);

    // IA Routes (User)
    Route::post('/ia', [IaController::class, 'store']);
    Route::get('/ia', [IaController::class, 'index']);
    Route::get('/ia/{id}/download/{type?}', [IaController::class, 'download']);

    // MoA Routes (Admin)
    Route::get('/admin/moa', [MoaController::class, 'indexAdmin']);
    Route::post('/admin/moa/{id}/status', [MoaController::class, 'updateStatus']);
    Route::get('/admin/moa/{id}', [MoaController::class, 'showAdmin']);

    Route::get('/admin/ia', [IaController::class, 'indexAdmin']);
    Route::post('/admin/ia/{id}/status', [IaController::class, 'updateStatus']);
    Route::get('/admin/ia/{id}', [IaController::class, 'showAdmin']);

    Route::get('/admin/peserta', [PesertaController::class, 'index']);
    Route::get('/admin/peserta/{id}', [PesertaController::class, 'show']);

    Route::post('/admin/tambah-peserta', [PesertaController::class, 'store']);
    Route::get('/admin/edit-peserta/{id}', [PesertaController::class, 'show']);
    Route::put('/admin/edit-peserta/{id}', [PesertaController::class, 'update']);
    Route::delete('/admin/peserta/{id}', [PesertaController::class, 'destroy']);


    Route::get('/admin/surat/{jenis}/{id}', [SuratController::class, 'show']);
    Route::get('/admin/surat-masuk', [AdminController::class, 'index']);
    Route::post('/admin/surat/{jenis}/{id}/approve', [SuratController::class, 'approve']);
    Route::post('/admin/surat/{jenis}/{id}/reject', [SuratController::class, 'reject']);
    Route::post('/admin/surat/loa/{id}/generate', [SuratController::class, 'generateLoa']); 
    Route::get('/admin/surat-selesai', [SuratController::class, 'getSuratSelesai']);
});
