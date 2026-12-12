<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;
Route::get('/health', fn () => ['status' => 'ok', 'academy' => 'Al-Nasr']);
Route::get('/courses',[CourseController::class,'index']);
Route::get('/courses/{slug}',[CourseController::class,'show']);
Route::post('/enrollments',[EnrollmentController::class,'storePublic'])->middleware('throttle:10,1');
Route::post('/auth/login',[AuthController::class,'login'])->middleware('throttle:20,1');
Route::prefix('admin')->middleware(['auth:sanctum', \App\Http\Middleware\ActiveAdmin::class])->group(function () {
    Route::post('/logout',[AuthController::class,'logout']);
    Route::match(['get','put'],'/profile',[AuthController::class,'profile']);
});
Route::prefix('admin')->middleware(\App\Http\Middleware\SharedAdministration::class)->group(function () {
    Route::get('/courses',[CourseController::class,'adminIndex']);
    Route::post('/courses',[CourseController::class,'save']);
    Route::put('/courses/{course}',[CourseController::class,'save']);
    Route::post('/courses/{course}/image',[CourseController::class,'image']);
    Route::delete('/courses/{course}',[CourseController::class,'destroy']);
    Route::get('/students',[StudentController::class,'index']);
    Route::post('/students',[StudentController::class,'save']);
    Route::put('/students/{student}',[StudentController::class,'save']);
    Route::delete('/students/{student}',[StudentController::class,'destroy']);
    Route::get('/enrollments',[EnrollmentController::class,'index']);
    Route::post('/enrollments',[EnrollmentController::class,'store']);
    Route::put('/enrollments/{enrollment}',[EnrollmentController::class,'update']);
    Route::delete('/enrollments/{enrollment}',[EnrollmentController::class,'destroy']);
    Route::get('/fees',[FinanceController::class,'index']);
    Route::post('/fees',[FinanceController::class,'store']);
    Route::put('/fees/{fee}',[FinanceController::class,'update']);
    Route::post('/fees/{fee}/payments',[FinanceController::class,'pay']);
    Route::get('/receipts',[FinanceController::class,'receipts']);
    Route::match(['get','put'],'/hostel',[FinanceController::class,'hostel']);
});
