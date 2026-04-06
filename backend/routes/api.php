<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/jobs', [JobController::class, 'index']);
Route::get('/jobs/{id}', [JobController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/payment/initiate-esewa', [PaymentController::class, 'initiateEsewa'])->middleware('role:job_seeker');
    Route::post('/payment/verify-esewa', [PaymentController::class, 'verifyEsewa'])->middleware('role:job_seeker');

    Route::post('/jobs', [JobController::class, 'store'])->middleware('role:company');
    Route::put('/jobs/{id}', [JobController::class, 'update'])->middleware('role:company');
    Route::delete('/jobs/{id}', [JobController::class, 'destroy'])->middleware('role:company');
    Route::post('/jobs/{id}/save', [JobController::class, 'save'])->middleware('role:job_seeker');
    Route::delete('/jobs/{id}/save', [JobController::class, 'unsave'])->middleware('role:job_seeker');
    Route::get('/saved-jobs', [JobController::class, 'saved'])->middleware('role:job_seeker');

    Route::post('/apply-job', [ApplicationController::class, 'apply'])->middleware('paid');
    Route::get('/my-applications', [ApplicationController::class, 'myApplications'])->middleware('role:job_seeker');
    Route::get('/applications', [ApplicationController::class, 'companyApplications'])->middleware('role:company');
    Route::post('/applications/{id}/shortlist', [ApplicationController::class, 'shortlist'])->middleware('role:company');
    Route::get('/applications/{id}/download-cv', [ApplicationController::class, 'downloadCv'])->middleware('role:company');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/companies', [AdminController::class, 'companies']);
        Route::post('/approve-company', [AdminController::class, 'approveCompany']);
        Route::post('/verify-payment', [AdminController::class, 'verifyPayment']);
        Route::get('/analytics', [AdminController::class, 'analytics']);
    });
});
