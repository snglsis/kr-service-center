<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RequestController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('requests.index'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Службова перевірка готовності: процес працює і база даних доступна (п. 3.10).
Route::get('/health', function () {
    try {
        DB::select('select 1');

        return response()->json(['status' => 'ok']);
    } catch (Throwable) {
        return response()->json(['status' => 'database_unavailable'], 503);
    }
});

Route::middleware('auth')->prefix('requests')->name('requests.')->group(function () {
    Route::get('/', [RequestController::class, 'index'])->name('index');
    Route::get('/create', [RequestController::class, 'create'])->name('create');
    Route::post('/', [RequestController::class, 'store'])->name('store');
    Route::get('/{id}', [RequestController::class, 'show'])->whereNumber('id')->name('show');
    Route::get('/{id}/edit', [RequestController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::patch('/{id}', [RequestController::class, 'update'])->whereNumber('id')->name('update');
    Route::post('/{id}/assign', [RequestController::class, 'assign'])->name('assign');
    Route::post('/{id}/diagnosis/start', [RequestController::class, 'startDiagnosis'])->name('diagnosis.start');
    Route::post('/{id}/diagnosis', [RequestController::class, 'saveDiagnosis'])->name('diagnosis.save');
    Route::post('/{id}/works', [RequestController::class, 'addWork'])->name('works.add');
    Route::post('/{id}/submit', [RequestController::class, 'submit'])->name('submit');
    Route::post('/{id}/works/approve', [RequestController::class, 'approve'])->name('works.approve');
    Route::post('/{id}/works/decline', [RequestController::class, 'decline'])->name('works.decline');
    Route::post('/{id}/start-work', [RequestController::class, 'startWork'])->name('start-work');
    Route::post('/{id}/execution-result', [RequestController::class, 'saveResult'])->name('result');
    Route::post('/{id}/complete', [RequestController::class, 'complete'])->name('complete');
});
