<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Kakao OAuth (공개)
Route::get('/auth/kakao/redirect', [AuthController::class, 'kakaoRedirect'])->name('auth.kakao.redirect');
Route::get('/auth/kakao/callback', [AuthController::class, 'kakaoCallback'])->name('auth.kakao.callback');

Route::get('/login', function () {
    return redirect()->route('auth.kakao.redirect');
})->name('login');

// 인증 필요 — 모든 페이지는 Vue SPA(app.blade.php)로 통일
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/current-user', [AuthController::class, 'currentUser'])->name('current-user');

    Route::get('/{any?}', function () {
        return view('app');
    })->where('any', '.*')->name('spa');
});
