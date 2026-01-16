<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Services\IpxeMenuService;
use App\Exceptions\RockyVersionNotFoundException;
use App\Exceptions\TemplatesEmptyException;
use App\Exceptions\IpxeMenuException;

class IpxeMenuController extends Controller
{
    protected $ipxeMenuService;
    
    public function __construct(IpxeMenuService $ipxeMenuService)
    {
        $this->ipxeMenuService = $ipxeMenuService;
    }
    
    /**
     * PXE 메뉴 생성 (2단계 메뉴 구조)
     * 
     * 1단계: 버전 선택 (Rocky Linux 9.4, 9.5 등)
     * 2단계: 템플릿 선택 (각 버전별 서브메뉴)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function createMenu(Request $request): JsonResponse
    {
        $menuFilePath = '/var/www/html/ipxe/menu.ipxe';
        
        try {
            // 1. 서비스에게 메뉴 생성 요청
            $createResult = $this->ipxeMenuService->createMenu();
            $menuContent = $createResult['menu_content'];
            
            // 2. 서비스에게 파일 저장 요청
            $saveResult = $this->ipxeMenuService->saveMenuToFile($menuContent, $menuFilePath);
            
            // 성공 응답
            return response()->json([
                'success' => true,
                'message' => 'iPXE menu file updated successfully',
                'file' => $saveResult['file'],
                'file_size' => $saveResult['file_size'],
                'versions' => $createResult['versions'],
                'templates_count' => $createResult['templates_count'],
                'generated_at' => date('Y-m-d H:i:s')
            ], 200);
            
        } catch (RockyVersionNotFoundException | TemplatesEmptyException | IpxeMenuException $e) {
            Log::error('Failed to generate PXE menu: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'status_code' => $e->getStatusCode(),
                'file' => $menuFilePath
            ]);
            
            throw $e;
            
        } catch (\Exception $e) {
            Log::error('Unexpected error while generating PXE menu: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $menuFilePath,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Failed to generate menu: ' . $e->getMessage(),
                'file' => $menuFilePath
            ], 500);
        }
    }
}

