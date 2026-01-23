<?php
// routes/api.php

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\IpxeMenuController;
use Illuminate\Http\Request;


// Kickstart Template API Group 
Route::prefix('kickstart')->group(function () {
    Route::get('templates', [TemplateController::class, 'handlerGetAllList']);
    Route::get('templates/{templateId}', [TemplateController::class, 'handlerGetById']);
    
    // RESTful 
    Route::post('templates', [TemplateController::class, 'handlerSave']);  
    Route::put('templates/{templateId}', [TemplateController::class, 'handlerUpdate']);  // 수정
    Route::delete('templates', [TemplateController::class, 'handlerDelete']);
    Route::post('templates/render', [TemplateController::class, 'handlerRender']);
 
    
    // update IPXE menu (/var/www/html/ipxe/menu.ipxe) 
    Route::post('ipxe-menu/update', [IpxeMenuController::class, 'createMenu']);
    
    // ============================================
    // 향후 확장 가능한 구조 (TODO)
    // ============================================
    // Route::get('packages', [PackageController::class, 'index']);           // 패키지 목록 조회
    // Route::post('packages', [PackageController::class, 'store']);         // 패키지 설정 저장
    // Route::get('network', [NetworkController::class, 'index']);           // 네트워크 설정 조회
    // Route::post('network', [NetworkController::class, 'store']);          // 네트워크 설정 저장
    // Route::get('accounts', [AccountController::class, 'index']);           // 계정 정보 조회
    // Route::post('accounts', [AccountController::class, 'store']);         // 계정 정보 저장
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::get('test-auto-reload', function() { return response()->json(['message' => '자동 반영 테스트 - ' . date('Y-m-d H:i:s')]); });