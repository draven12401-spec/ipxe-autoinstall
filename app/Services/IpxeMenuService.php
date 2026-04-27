<?php

namespace App\Services;

use App\Exceptions\RockyVersionNotFoundException;
use App\Exceptions\TemplatesEmptyException;

class IpxeMenuService
{
    public function __construct(
        private TemplateService $templateService,
    ) {}
    
    /**
     * Rocky Linux 버전 자동 감지
     * 
     * @return array
     * @throws RockyVersionNotFoundException
     */
    public function detectRockyVersions(): array
    {
        $htmlDir = '/var/www/html';
        $versions = [];
        
        // rocky9_* 패턴의 심볼릭 링크 또는 디렉토리 찾기
        $items = glob($htmlDir . '/rocky9_*');
        
        foreach ($items as $item) {
            // 심볼릭 링크이거나 디렉토리인 경우만 처리
            if (is_link($item) || is_dir($item)) {
                $basename = basename($item);
                // rocky9_X -> (ex: rocky9_4, rocky9_5)
                if (preg_match('/^rocky9_(\d+)$/', $basename, $matches)) {
                    $versionNum = $matches[1];
                    $versions[] = [
                        'id' => $basename,           // rocky9_4, rocky9_5
                        'version' => "9.{$versionNum}" // 9.4, 9.5
                    ];
                }
            }
        }
        
        // 버전 정렬 (9.4, 9.5 순서)
        usort($versions, function($a, $b) {
            return version_compare($a['version'], $b['version']);
        });
        
        return $versions;
    } // detectRockyVersions()
   
    /**
     * 메뉴 렌더링에 필요한 데이터 수집
     *
     * @return array{
     *   versions: array<int, array{id: string, version: string}>,
     *   templates: array<int, string>,
     *   pxeServerUrl: string,
     *   menuTimeout: int
     * }
     *
     * @throws RockyVersionNotFoundException
     * @throws TemplatesEmptyException
     */
    public function loadMenu(): array {
        $versions = $this->detectRockyVersions();
        if (empty($versions)) {
            throw new RockyVersionNotFoundException();
        }

        $templateDtos = $this->templateService->findAll();
        $templates = array_values(array_filter(
            array_map(static fn($dto) => trim($dto->name ?? ''), $templateDtos),
            static fn(string $name) => $name !== ''
        ));

        sort($templates, SORT_STRING);

        if (empty($templates)) {
            throw new TemplatesEmptyException();
        }

        $ipxeServerUrl = config('ipxe.server_url', 'http://192.168.211.140');
        $menuTimeout = (int) config('ipxe.menu_timeout', 30000);

        return [
            'versions' => $versions,
            'templates' => $templates,
            'ipxeServerUrl' => $ipxeServerUrl,
            'menuTimeout' => $menuTimeout,
        ];
    } // loadMenu()

    /**
     * Blade Rendering -> iPXE Script 
     *
     * @param array $data loadMenu() 반환 데이터
     * @return string
     */
    public function viewMenu(array $data): string {
        return view('ipxe.ipxe-menu', [
            'versions' => $data['versions'],
            'templates' => $data['templates'],
            'ipxeServerUrl' => $data['ipxeServerUrl'],
            'menuTimeout' => $data['menuTimeout'],
        ])->render();
    } // viewMenu()

    /**
     * 데이터 수집 -> Blade 렌더 오케스트레이션
     *
     * @return string
     *
     * @throws RockyVersionNotFoundException
     * @throws TemplatesEmptyException
     */
    public function createMenu(): string
    {
        $data = $this->loadMenu();
        return $this->viewMenu($data);
    } // createMenu()
} // IpxeMenuService