<?php

namespace App\Services;

use App\Dto\PartitionDto;
use Illuminate\Support\Facades\Log;

/**
 * Kickstart Partition Code 생성 서비스
 * 
 * PartitionDto 배열로부터 Kickstart partition 설정 코드를 생성합니다.
 * 
 * @see resources/js/features/kickstart/partition 및 PreviewService 파티션 코드 생성 로직
 */
class DeployKickstartCodeBuilderService
{
    /**
     * Repository 설정 코드 생성
     * 
     * @param string|null $repositoryUrl Repository URL (CMDLINE에서 파싱된 inst.repo 값)
     * @param string|null $defaultUrl 기본 URL (repositoryUrl이 없을 경우 사용)
     * @return string Repository 설정 코드
     */
    public function createRepositoryCode(?string $repositoryUrl, ?string $defaultUrl = null): string
    {
        $url = $repositoryUrl ?? $defaultUrl ?? 'http://192.168.211.140/rocky9_3';
        return "url --url=\"{$url}\"";
    }

    /**
     * PartitionDto 배열로부터 Kickstart partition 코드 생성
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @return string Kickstart partition 코드
     */
    public function createKickstartCode(array $partitions): string
    {
        $lines = [];
        
        // Data 디스크 사용 여부 확인
        $hasDataDisk = $this->hasDataDisk($partitions);
        
        
        // ignoredisk 
        $diskList = '__OS_DISK__';
        if ($hasDataDisk) {
            $diskList .= ',__DATA_DISK__';
        }
        $lines[] = "ignoredisk --only-use={$diskList}";
        $lines[] = 'clearpart --all --initlabel';
        $lines[] = 'bootloader --boot-drive=__OS_DISK__';
        $lines[] = '';
        
        // OS 디스크 처리
        $osPartitions = $this->getPartitionsForDisk($partitions, '__OS_DISK__');
        $this->createDiskPartitionCode($lines, $osPartitions, '__OS_DISK__', 'OS');
        
        // Data 디스크 처리
        if ($hasDataDisk) {
            $dataPartitions = $this->getPartitionsForDisk($partitions, '__DATA_DISK__');
            $this->createDiskPartitionCode($lines, $dataPartitions, '__DATA_DISK__', 'Data');
        }
        
        return implode("\n", $lines);
    }
    
    /**
     * 특정 디스크의 파티션 코드 생성
     * 
     * @param array &$lines 출력 라인 배열 (참조)
     * @param PartitionDto[] $partitions 해당 디스크의 파티션들
     * @param string $onDisk 디스크 플레이스홀더 (__OS_DISK__ 또는 __DATA_DISK__)
     * @param string $diskLabel 디스크 라벨 (OS 또는 Data)
     */
    private function createDiskPartitionCode(array &$lines, array $partitions, string $onDisk, string $diskLabel): void
    {
        // Standard 파티션 (vgName이 null인 것들)
        $standardPartitions = $this->getStandardPartitions($partitions);
        
        if (!empty($standardPartitions)) {
            foreach ($standardPartitions as $part) {
                $sizeOption = $part->isGrow ? '--size=1024 --grow' : "--size={$part->size}";
                $lines[] = "part {$part->mountPoint} --fstype=\"{$part->fileSystem}\" --ondisk={$onDisk} {$sizeOption}";
            }
        }
        
        // LVM 파티션 (vgName이 있는 것들을 VG별로 그룹화)
        $vgNames = $this->getVgsForDisk($partitions);
        
        foreach ($vgNames as $vgName) {
            $lvPartitions = $this->getLvsByVgName($partitions, $vgName);
            
            if (!empty($lvPartitions)) {
                $pvName = $this->createPvName($vgName);
                $lines[] = "part {$pvName} --fstype=\"lvmpv\" --ondisk={$onDisk} --size=1024 --grow";
                $lines[] = "volgroup {$vgName} --pesize=4096 {$pvName}";
                
                // 고정 크기 LV 먼저
                foreach ($lvPartitions as $lv) {
                    if (!$lv->isGrow) {
                        $lines[] = "logvol {$lv->mountPoint} --fstype=\"{$lv->fileSystem}\" --size={$lv->size} --name={$lv->lvName} --vgname={$vgName}";
                    }
                }
                
                // grow LV 나중에
                foreach ($lvPartitions as $lv) {
                    if ($lv->isGrow) {
                        $lines[] = "logvol {$lv->mountPoint} --fstype=\"{$lv->fileSystem}\" --size=1024 --grow --name={$lv->lvName} --vgname={$vgName}";
                    }
                }
            }
        }
    }
    
    /**
     * PV 이름 생성
     * 
     * VG 이름이 'vg-' 로 시작하면 접두어를 제거하고 'pv.' 접두어를 붙임
     * 예: 'vg-os' -> 'pv.os', 'vg-data' -> 'pv.data', 'mygroup' -> 'pv.mygroup'
     * 
     * @param string $vgName Volume Group 이름
     * @return string Physical Volume 이름
     */
    public function createPvName(string $vgName): string
    {
        $suffix = str_starts_with($vgName, 'vg-') ? substr($vgName, 3) : $vgName;
        return "pv.{$suffix}";
    }
    
    /**
     * 특정 디스크의 VG 목록 추출 (중복 제거)
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @return string[] VG 이름 배열 (중복 제거됨)
     */
    public function getVgsForDisk(array $partitions): array
    {
        $vgNames = [];
        
        foreach ($partitions as $part) {
            if ($part->vgName !== null && !in_array($part->vgName, $vgNames, true)) {
                $vgNames[] = $part->vgName;
            }
        }
        
        return $vgNames;
    }
    
    /**
     * VG 이름으로 해당 VG의 LV 파티션들 조회
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @param string $vgName Volume Group 이름
     * @return PartitionDto[] 해당 VG의 LV 파티션들
     */
    public function getLvsByVgName(array $partitions, string $vgName): array
    {
        return array_filter($partitions, fn($part) => $part->vgName === $vgName);
    }
    
    /**
     * 특정 디스크의 파티션들 필터링
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @param string $onDisk 디스크 플레이스홀더 (__OS_DISK__ 또는 __DATA_DISK__)
     * @return PartitionDto[] 해당 디스크의 파티션들
     */
    public function getPartitionsForDisk(array $partitions, string $onDisk): array
    {
        return array_filter($partitions, fn($part) => $part->onDisk === $onDisk);
    }
    
    /**
     * Standard 파티션들 필터링 (vgName이 null인 것들)
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @return PartitionDto[] Standard 파티션들
     */
    public function getStandardPartitions(array $partitions): array
    {
        return array_filter($partitions, fn($part) => $part->vgName === null);
    }
    
    /**
     * LVM 파티션들 필터링 (vgName이 있는 것들)
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @return PartitionDto[] LVM 파티션들
     */
    public function getLvmPartitions(array $partitions): array
    {
        return array_filter($partitions, fn($part) => $part->vgName !== null);
    }
    
    /**
     * Data 디스크 사용 여부 확인
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @return bool Data 디스크 파티션이 하나라도 있으면 true
     */
    public function hasDataDisk(array $partitions): bool
    {
        foreach ($partitions as $part) {
            if ($part->onDisk === '__DATA_DISK__') {
                return true;
            }
        }
        return false;
    }
    
    /**
     * PartitionDto 배열 유효성 검증
     * 
     * @param PartitionDto[] $partitions 파티션 DTO 배열
     * @return array ['valid' => bool, 'errors' => string[]]
     */
    public function validatePartitions(array $partitions): array
    {
        $errors = [];
        
        // OS 디스크에 최소 하나의 파티션이 있어야 함
        $osPartitions = $this->getPartitionsForDisk($partitions, '__OS_DISK__');
        if (empty($osPartitions)) {
            $errors[] = 'OS 디스크에 최소 하나의 파티션이 필요합니다.';
        }
        
        // /boot 또는 /boot/efi 파티션 존재 확인
        $hasBootPartition = false;
        foreach ($osPartitions as $part) {
            if (in_array($part->mountPoint, ['/boot', '/boot/efi'], true)) {
                $hasBootPartition = true;
                break;
            }
        }
        if (!$hasBootPartition) {
            $errors[] = 'OS 디스크에 /boot 또는 /boot/efi 파티션이 필요합니다.';
        }
        
        // root (/) 파티션 존재 확인
        $hasRootPartition = false;
        foreach ($osPartitions as $part) {
            if ($part->mountPoint === '/') {
                $hasRootPartition = true;
                break;
            }
        }
        if (!$hasRootPartition) {
            $errors[] = 'OS 디스크에 / (root) 파티션이 필요합니다.';
        }
        
        // LVM 파티션 검증: vgName이 있으면 lvName도 있어야 함 (DTO에서 이미 검증됨)
        foreach ($partitions as $part) {
            $hasVg = $part->vgName !== null;
            $hasLv = $part->lvName !== null;
            if ($hasVg !== $hasLv) {
                $errors[] = "파티션 {$part->mountPoint}: LVM 파티션은 vgName과 lvName이 모두 필요합니다.";
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}
