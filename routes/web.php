<?php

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


Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');

// ============================================
// Auto Install Manager 웹 라우트
// ============================================

// 메인 메뉴 (KickStart / AutoInstall 선택)
Route::get('/', function () {
    return view('main-menu');
});

// KickStart 그룹
Route::prefix('kickstart')->group(function () {
    // KickStart 메인 메뉴 (4개 항목 선택)
    Route::get('/', function () {
        return view('kickstart');
    });
    
    // KickStart 파티션 관리 그룹
    Route::prefix('partition')->group(function () {
        Route::get('/', function () {
            return view('kickstart.partition');
        });
    });
});