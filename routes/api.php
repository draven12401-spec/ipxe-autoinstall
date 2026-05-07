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
    Route::get('templates', [TemplateController::class, 'findAll']);
    Route::get('templates/page', [TemplateController::class, 'findPage']);
    Route::get('templates/{templateId}', [TemplateController::class, 'findById']);
    
    // RESTful 
    Route::post('templates', [TemplateController::class, 'create']);  
    Route::put('templates/{templateId}', [TemplateController::class, 'update']);  
    Route::delete('templates', [TemplateController::class, 'delete']);

    // templates/{templateId}/include
    Route::get('templates/{templateId}/preview', [TemplateController::class, 'preview']); 
    Route::post('templates/deploy', [TemplateController::class, 'deploy']);
    
});

// iPXE menu script Endpoint 
Route::get('ipxe/menu.ipxe', [IpxeMenuController::class, 'createMenu'])->name('ipxe.menu');

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('test-auto-reload', function() { return response()->json(['message' => '자동 반영 테스트 - ' . date('Y-m-d H:i:s')]); });