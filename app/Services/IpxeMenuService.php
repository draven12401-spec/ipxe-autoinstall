<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Exceptions\RockyVersionNotFoundException;
use App\Exceptions\TemplatesEmptyException;

class IpxeMenuService
{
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
    }
    
    /**
     * Laravel Storage에서 템플릿 목록 가져오기
     * 
     * @return array
     */
    public function getTemplatesFromStorage(): array
    {
        $templatesDir = config('templates.storage_directory');
        $templates = [];
        
        try {
            // 파일 시스템 캐시 클리어 (타이밍 문제 해결)
            $storagePath = Storage::path($templatesDir);
            clearstatcache(true, $storagePath);
            
            $files = Storage::files($templatesDir);
            
            foreach ($files as $file) {
                // only .json file
                if (pathinfo($file, PATHINFO_EXTENSION) !== 'json') {
                    continue;
                }
                
                // 파일명에서 템플릿 이름 추출 (확장자 제거)
                $templateName = basename($file, '.json');
                
                // 파일이 실제로 존재하는지 확인 (타이밍 문제 해결)
                $filePath = Storage::path($file);
                clearstatcache(true, $filePath);
                
                if (!file_exists($filePath)) {
                    Log::debug('IpxeMenuService: File does not exist yet (timing issue): ' . $filePath);
                    continue;
                }
                
                $templates[] = $templateName;
            }
            
            sort($templates);
            
        } catch (\Exception $e) {
            Log::error('Failed to get templates from storage: ' . $e->getMessage());
        }
        
        return $templates;
    }
    
    /**
     * 메뉴 콘텐츠 생성
     * 
     * @param array $versions
     * @param array $templates
     * @return string
     */
    public function buildMenuContent(array $versions, array $templates): string
    {
        $versionMenuItems = [];
        $versionSubmenus = [];
        $bootSections = [];
        
        foreach ($versions as $version) {
            $versionId = $version['id'];           // rocky9_4
            $versionNum = $version['version'];      // 9.4
            $menuId = $versionId . '_menu';        // rocky9_4_menu
            
            // 메인 메뉴에 버전 선택 항목 추가
            $versionMenuItems[] = "item {$menuId}         Rocky Linux {$versionNum} Install";
            
            // 각 버전별 서브메뉴 생성
            $submenuItems = [];
            $submenuBootSections = [];
            
            // 템플릿별 메뉴 항목 생성
            foreach ($templates as $template) {
                // 템플릿 이름에서 표시용 이름 추출 (예: 2025-12-31-DB#1 -> DB#1)
                $displayName = preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $template);
                
                // 메뉴 항목 ID 생성 (버전 + 템플릿)
                $templateMenuId = $versionId . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($template));
                
                // 서브메뉴 항목 추가
                $submenuItems[] = "item {$templateMenuId}         Auto Install - {$displayName}";
                
                // 부팅 섹션 생성
                $submenuBootSections[] = <<<BOOT
# Rocky Linux {$versionNum} 자동 설치 - {$displayName}
:{$templateMenuId}
echo
echo ============================================
echo   Rocky Linux {$versionNum} - Kickstart Auto Install
echo   Template: {$displayName}
echo ============================================
echo
echo Loading kernel and initrd...
kernel \${server}/{$versionId}/images/pxeboot/vmlinuz inst.repo=\${server}/{$versionId} inst.ks=\${server}/ks/base-ks.cfg inst.ks.template={$template} inst.text
initrd \${server}/{$versionId}/images/pxeboot/initrd.img
boot

BOOT;
            }
            
            // 수동 설치 항목 추가
            $manualMenuId = $versionId . '_manual';
            $submenuItems[] = "item {$manualMenuId}         Graphical Install (Manual)";
            $submenuItems[] = "item back_to_main         Back to Main Menu";
            
            // 수동 설치 부팅 섹션
            $submenuBootSections[] = <<<BOOT
# Rocky Linux {$versionNum} 수동 설치 (Graphical/Anaconda)
:{$manualMenuId}
echo
echo ============================================
echo   Rocky Linux {$versionNum} - Graphical Install
echo ============================================
echo
echo Loading kernel and initrd...
kernel \${server}/{$versionId}/images/pxeboot/vmlinuz inst.repo=\${server}/{$versionId}
initrd \${server}/{$versionId}/images/pxeboot/initrd.img
boot

BOOT;
            
            // 뒤로 가기 섹션
            $submenuBootSections[] = <<<BOOT
# 메인 메뉴로 돌아가기
:back_to_main
goto start

BOOT;
            
            // 서브메뉴 생성
            $firstTemplateId = $versionId . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($templates[0]));
            $submenuDefault = !empty($templates) ? $firstTemplateId : $manualMenuId;
            
            // 서브메뉴 항목들을 문자열로 결합
            $submenuItemsStr = implode("\n", $submenuItems);
            
            $versionSubmenus[] = <<<SUBMENU
# Rocky Linux {$versionNum} 서브메뉴
:{$menuId}
menu ============================================
menu   Rocky Linux {$versionNum} - Template Selection
menu ============================================
menu
item --gap --             --- Templates ---
{$submenuItemsStr}
choose --timeout \${menu-timeout} --default {$submenuDefault} selected
goto \${selected}

SUBMENU;
            
            // 부팅 섹션들을 전체 목록에 추가
            $bootSections = array_merge($bootSections, $submenuBootSections);
        }
        
        // 메뉴 파일 전체 생성
        $versionMenuItemsStr = implode("\n", $versionMenuItems);
        $versionSubmenusStr = implode("\n", $versionSubmenus);
        $bootSectionsStr = implode("\n", $bootSections);
        
        // 기본 메뉴 항목 설정 (첫 번째 버전의 서브메뉴)
        $firstVersionMenuId = !empty($versions) ? $versions[0]['id'] . '_menu' : 'rocky9_4_menu';
        
        // 전체 menu.ipxe 파일 생성
        $updatedMenu = <<<MENU
#!ipxe

# ============================================
# PXE Boot Server - Main Menu
# ============================================

# 서버 설정
set server http://192.168.211.140

# 메뉴 타임아웃 설정
set menu-timeout 30000
set menu-default {$firstVersionMenuId}

# 메인 메뉴 시작
:start
menu ============================================
menu        PXE Boot Server - Main Menu
menu ============================================
menu
item --gap --             --- Rocky Linux Versions ---
{$versionMenuItemsStr}
item --gap --             --- Utilities ---
item localboot            Boot from Local Disk
item shell                iPXE Shell
item reboot               Reboot
item --gap --
item exit                 Exit to BIOS
choose --timeout \${menu-timeout} --default \${menu-default} selected
goto \${selected}

{$versionSubmenusStr}

{$bootSectionsStr}

# 로컬 디스크 부팅
:localboot
echo Booting from local disk...
exit 1

# iPXE 쉘
:shell
echo Type 'exit' to return to menu
shell
goto start

# 재부팅
:reboot
reboot

# BIOS로 종료
:exit
exit

MENU;
        
        return $updatedMenu;
    }
    
    /**
     * iPXE 메뉴 생성 (전체 프로세스)
     * 
     * @return array
     * @throws RockyVersionNotFoundException
     * @throws TemplatesEmptyException
     */
    public function createMenu(): array
    {
        // 1. 버전 자동 감지
        $versions = $this->detectRockyVersions();
        
        if (empty($versions)) {
            throw new RockyVersionNotFoundException();
        }
        
        // 2. 템플릿 목록 가져오기
        $templates = $this->getTemplatesFromStorage();
        
        if (empty($templates)) {
            throw new TemplatesEmptyException();
        }
        
        // 3. 메뉴 생성
        $menuContent = $this->buildMenuContent($versions, $templates);
        
        return [
            'menu_content' => $menuContent,
            'versions' => array_map(function($v) { return $v['version']; }, $versions),
            'templates_count' => count($templates),
        ];
    }
    
    /**
     * iPXE 메뉴 파일 저장
     * 
     * @param string $menuContent 생성된 메뉴 콘텐츠
     * @param string $filePath 저장할 파일 경로 (기본값: /var/www/html/ipxe/menu.ipxe)
     * @return array 파일 저장 결과
     * @throws \Exception
     */
    public function saveMenuToFile(string $menuContent, string $filePath = '/var/www/html/ipxe/menu.ipxe'): array
    {
        // 디렉토리 존재 확인 및 생성
        $menuDir = dirname($filePath);
        if (!is_dir($menuDir)) {
            if (!mkdir($menuDir, 0755, true)) {
                throw new \Exception("Failed to create directory: {$menuDir}");
            }
            Log::info("Created directory: {$menuDir}");
        }
        
        // 파일에 메뉴 콘텐츠 저장
        $bytesWritten = file_put_contents($filePath, $menuContent);
        
        if ($bytesWritten === false) {
            throw new \Exception("Failed to write menu file: {$filePath}");
        }
        
        // 파일 권한 설정 (읽기 가능하도록)
        chmod($filePath, 0644);
        
        // 성공 로그
        Log::info("iPXE menu file updated successfully", [
            'file' => $filePath,
            'size' => $bytesWritten
        ]);
        
        return [
            'file' => $filePath,
            'file_size' => $bytesWritten,
            'success' => true
        ];
    }
    
    /**
     * iPXE 메뉴 생성 및 파일 저장 (전체 프로세스)
     * 
     * @param string|null $filePath 저장할 파일 경로 (기본값: /var/www/html/ipxe/menu.ipxe)
     * @return array
     * @throws RockyVersionNotFoundException
     * @throws TemplatesEmptyException
     * @throws \Exception
     */
    public function createAndSaveMenu(?string $filePath = null): array
    {
        $filePath = $filePath ?? '/var/www/html/ipxe/menu.ipxe';
        
        // 1. 메뉴 생성
        $result = $this->createMenu();
        $menuContent = $result['menu_content'];
        
        // 2. 파일 저장
        $saveResult = $this->saveMenuToFile($menuContent, $filePath);
        
        return [
            'menu_content' => $menuContent,
            'versions' => $result['versions'],
            'templates_count' => $result['templates_count'],
            'file' => $saveResult['file'],
            'file_size' => $saveResult['file_size'],
        ];
    }
}