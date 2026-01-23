<?php

namespace App\Services;

use App\Dto\DiskAssignmentDto;
use App\Dto\TemplateDto;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use Illuminate\Support\Facades\Log;

/**
 * 렌더링 서비스
 * 
 * Plain text 입력을 받아 Kickstart 코드를 생성합니다.
 * DiskParserService, DiskSelectorService, TemplateService, ConvertToKsCodeService를 조합하여 사용합니다.
 */
class RenderService
{
    public function __construct(
        private DiskParserService $diskParser,
        private DiskSelectorService $diskSelector,
        private TemplateService $templateService,
        private ConvertToKsCodeService $convertToKsCodeService,
    ) {}

    /**
     * Raw input에서 Kickstart 코드 렌더링
     * 
     * @param string $rawInput Plain text 입력 (CMDLINE, LSBLK, BY-ID 섹션)
     * @return string 최종 Kickstart 코드
     * @throws TemplateNotFoundException
     * @throws TemplateStorageException
     */
    public function render(string $rawInput): string
    {
        // 1. Raw input 파싱 → 템플릿 이름 + 디스크 목록 + repository URL
        $parsed = $this->diskParser->parse($rawInput);
        $templateName = $parsed['templateName'];
        $disks = $parsed['disks'];
        $repositoryUrl = $parsed['repositoryUrl'] ?? null;
        
        Log::info('RenderService: Template name = ' . $templateName . ', Disks found = ' . count($disks) . 
            ', Repository URL = ' . ($repositoryUrl ?? '(default)'));
        
        // 2. 디스크 선택 → OS/Data 디스크 결정
        $assignment = $this->diskSelector->select($disks);
        
        Log::info('RenderService: OS_DISK = ' . $assignment->osDisk->kernelName . 
            ', DATA_DISK = ' . ($assignment->dataDisk?->kernelName ?? 'none'));
        
        // 3. 템플릿 로드
        $template = $this->templateService->findByName($templateName);
        
        if ($template === null) {
            throw TemplateNotFoundException::byName($templateName);
        }
        
        // 4. Repository 설정 코드 생성
        $repoCode = $this->convertToKsCodeService->createRepositoryCode($repositoryUrl);
        
        // 5. Partition 설정 코드 생성
        if (empty($template->partitions)) {
            throw new TemplateStorageException('Partitions not found in template: ' . $templateName);
        }
        
        $partitionCode = $this->convertToKsCodeService->createKickstartCode($template->partitions);
        
        if (empty($partitionCode)) {
            throw new TemplateStorageException('Failed to generate kickstart code for template: ' . $templateName);
        }
        
        // 6. 플레이스홀더 치환
        $partitionCode = $this->replacePlaceholders($partitionCode, $assignment);
        
        // 7. Repository + Partition 조합하여 완전한 Kickstart 코드 생성
        $fullKickstartCode = $repoCode . "\n\n" . $partitionCode;
        
        Log::info('RenderService: Render completed for template: ' . $templateName);
        
        return $fullKickstartCode;
    }


    /**
     * 플레이스홀더 치환
     * 
     * __OS_DISK__ → /dev/disk/by-id/xxx
     * __DATA_DISK__ → /dev/disk/by-id/xxx (또는 빈 문자열)
     * 
     * @param string $kickstartCode
     * @param DiskAssignmentDto $assignment
     * @return string
     */
    private function replacePlaceholders(string $kickstartCode, DiskAssignmentDto $assignment): string
    {
        $osDiskPath = $assignment->getOsDiskPath();
        $dataDiskPath = $assignment->getDataDiskPath();
        
        Log::info('RenderService: Replacing placeholders - __OS_DISK__ = ' . $osDiskPath . 
            ', __DATA_DISK__ = ' . ($dataDiskPath ?? '(empty)'));
        
        // OS_DISK 치환
        $result = str_replace('__OS_DISK__', $osDiskPath, $kickstartCode);
        
        // DATA_DISK 치환
        if ($dataDiskPath) {
            $result = str_replace('__DATA_DISK__', $dataDiskPath, $result);
        } else {
            // DATA_DISK가 없으면 빈 문자열로 치환
            $result = str_replace('__DATA_DISK__', '', $result);
        }
        
        return $result;
    }
}

