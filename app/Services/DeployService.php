<?php

namespace App\Services;

use App\Dto\DiskAssignmentDto;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use Illuminate\Support\Facades\Log;

/**
 * 배포 서비스
 *
 * Plain text 입력을 받아 Kickstart 코드를 생성합니다.
 * DeployPayloadParserService, DeployDiskAssignmentService, TemplateService, DeployKickstartCodeBuilderService를 조합하여 사용합니다.
 */
class DeployService
{
    public function __construct(
        private DeployPayloadParserService $deployPayloadParserService,
        private DeployDiskAssignmentService $deployDiskAssignmentService,
        private TemplateService $templateService,
        private DeployKickstartCodeBuilderService $deployKickstartCodeBuilderService,
    ) {}

    /**
     * Deploy KickstartCode
     *
     * @param string $deployTargetPayload : Plain text from Install Target Server (CMDLINE, LSBLK, BY-ID Sections)
     * @return string  KickstartCode
     * @throws TemplateNotFoundException
     * @throws TemplateStorageException
     */

    public function createDeployKickstartCode(string $deployTargetPayload): string
    {
        // 1. deployTargetPayload → templateName + disks + repositoryUrl
        $parsed = $this->deployPayloadParserService->parse($deployTargetPayload);
        $templateName = $parsed['templateName'];
        $disks = $parsed['disks'];
        $repositoryUrl = $parsed['repositoryUrl'] ?? null;

        Log::info('DeployService: Template name = ' . $templateName . ', Disks found = ' . count($disks) .
            ', Repository URL = ' . ($repositoryUrl ?? '(default)'));

        // 2. 디스크 선택 → OS/Data 디스크 결정
        $assignment = $this->deployDiskAssignmentService->select($disks);

        Log::info('DeployService: OS_DISK = ' . $assignment->osDisk->kernelName .
            ', DATA_DISK = ' . ($assignment->dataDisk?->kernelName ?? 'none'));

        // 3. templateDto from templateName
        $template = $this->templateService->findByName($templateName);

        if ($template === null) {
            throw TemplateNotFoundException::byName($templateName);
        }

        // 4. Repository 설정 코드 생성
        $repoCode = $this->deployKickstartCodeBuilderService->createRepositoryCode($repositoryUrl);

        // 5. Partition 설정 코드 생성
        if (empty($template->partitions)) {
            throw new TemplateStorageException('Partitions not found in template: ' . $templateName);
        }

        $partitionCode = $this->deployKickstartCodeBuilderService->createKickstartCode($template->partitions);

        if (empty($partitionCode)) {
            throw new TemplateStorageException('Failed to generate kickstart code for template: ' . $templateName);
        }

        // 6. 플레이스홀더 치환
        $partitionCode = $this->replacePlaceholders($partitionCode, $assignment);

        // 7. Repository + Partition 조합하여 완전한 Kickstart 코드 생성
        $kickstartCode = $repoCode . "\n\n" . $partitionCode;

        Log::info('DeployService: Deploy completed for template: ' . $templateName);

        return $kickstartCode;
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

        Log::info('DeployService: Replacing placeholders - __OS_DISK__ = ' . $osDiskPath .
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