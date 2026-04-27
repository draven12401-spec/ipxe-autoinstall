<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
     * iPXE 메뉴 스크립트 동적 렌더링 응답
     *
     * @param Request $request
     * @return Response
     */
    public function createMenu(Request $request): Response
    {
        try {
            $menuContent = $this->ipxeMenuService->createMenu();

            return response($menuContent, 200)
                ->header('Content-Type', 'text/plain; charset=UTF-8')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        } catch (RockyVersionNotFoundException | TemplatesEmptyException | IpxeMenuException $e) {
            Log::error('Failed to render iPXE menu script: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'status_code' => $e->getStatusCode(),
            ]);

            return response("#!ipxe\necho {$e->getMessage()}\n", $e->getStatusCode())
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        } catch (\Exception $e) {
            Log::error('Unexpected error while rendering iPXE menu script: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'trace' => $e->getTraceAsString()
            ]);

            return response("#!ipxe\necho Failed to render menu\n", 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }
} // IpxeMenuController