<?php

namespace App\Services;

use App\Dto\DiskDto;
use App\Dto\DiskAssignmentDto;
use App\Exceptions\TemplateStorageException;
use Illuminate\Support\Facades\Log;

/**
 * 디스크 선택 서비스
 * 
 * DiskDto 배열에서 유효한 디스크를 필터링하고
 * OS 디스크와 Data 디스크를 결정합니다.
 */
class DiskSelectorService
{
    /**
     * 디스크 배열에서 OS/Data 디스크 선택
     * 
     * @param DiskDto[] $disks 디스크 DTO 배열
     * @return DiskAssignmentDto
     * @throws TemplateStorageException
     */
    public function select(array $disks): DiskAssignmentDto
    {
        // 유효한 디스크만 필터링
        $validDisks = $this->filterValidDisks($disks);
        
        Log::info('DiskSelectorService: Valid disks after filtering: ' . count($validDisks));
        
        // 디스크 개수 검증 (0, 1, 2개만 허용)
        $this->validateDiskCount($validDisks);
        
        // OS/Data 디스크 결정
        return $this->determineAssignment($validDisks);
    }

    /**
     * 유효한 디스크 필터링 (가상/USB 장치 제외)
     * 
     * @param DiskDto[] $disks
     * @return DiskDto[]
     */
    private function filterValidDisks(array $disks): array
    {
        $validDisks = [];
        
        foreach ($disks as $disk) {
            if ($disk->isValidDisk()) {
                $validDisks[] = $disk;
                Log::debug('DiskSelectorService: Valid disk: ' . $disk->kernelName);
            } else {
                Log::debug('DiskSelectorService: Filtered out: ' . $disk->kernelName . 
                    ' (virtual=' . ($disk->isVirtualDevice() ? 'yes' : 'no') . 
                    ', usb=' . ($disk->isUsbDevice() ? 'yes' : 'no') . 
                    ', byIdNames=' . count($disk->byIdNames) . ')');
            }
        }
        
        return $validDisks;
    }

    /**
     * 디스크 개수 검증
     * 
     * @param DiskDto[] $disks
     * @throws TemplateStorageException
     */
    private function validateDiskCount(array $disks): void
    {
        $count = count($disks);
        
        if ($count === 0) {
            throw new TemplateStorageException('No valid disks found. At least one disk is required.');
        }
        
        if ($count > 2) {
            $diskNames = array_map(fn($d) => $d->kernelName, $disks);
            throw new TemplateStorageException(
                'Too many disks detected (' . $count . ' disks: ' . implode(', ', $diskNames) . '). ' .
                'Only 1 or 2 disks are supported (OS disk and optionally Data disk).'
            );
        }
    }

    /**
     * OS/Data 디스크 결정
     * 
     * 결정 기준:
     * 1. 크기 비교: 더 작은 디스크가 OS_DISK
     * 2. 크기가 같으면 HCTL 비교: Target 값이 작은 디스크가 OS_DISK
     * 
     * @param DiskDto[] $disks 1개 또는 2개 디스크
     * @return DiskAssignmentDto
     */
    private function determineAssignment(array $disks): DiskAssignmentDto
    {
        $count = count($disks);
        
        // 디스크가 1개면 OS_DISK만
        if ($count === 1) {
            Log::info('DiskSelectorService: Single disk mode - OS_DISK = ' . $disks[0]->kernelName);
            return new DiskAssignmentDto(osDisk: $disks[0]);
        }
        
        // 디스크가 2개일 때
        $disk1 = $disks[0];
        $disk2 = $disks[1];
        
        Log::info('DiskSelectorService: Dual disk mode - determining OS/Data assignment');
        Log::debug('DiskSelectorService: Disk1: ' . $disk1->kernelName . ' (' . $disk1->sizeByte . ' bytes)');
        Log::debug('DiskSelectorService: Disk2: ' . $disk2->kernelName . ' (' . $disk2->sizeByte . ' bytes)');
        
        // 기준 1: 크기 비교 (더 작은 디스크가 OS_DISK)
        if ($disk1->sizeByte < $disk2->sizeByte) {
            Log::info('DiskSelectorService: Size criterion - ' . $disk1->kernelName . ' = OS_DISK (smaller)');
            return new DiskAssignmentDto(osDisk: $disk1, dataDisk: $disk2);
        }
        
        if ($disk1->sizeByte > $disk2->sizeByte) {
            Log::info('DiskSelectorService: Size criterion - ' . $disk2->kernelName . ' = OS_DISK (smaller)');
            return new DiskAssignmentDto(osDisk: $disk2, dataDisk: $disk1);
        }
        
        // 기준 2: 크기가 같으면 HCTL 비교
        Log::info('DiskSelectorService: Same size - applying HCTL criterion');
        return $this->compareByHctl($disk1, $disk2);
    }

    /**
     * HCTL 기준으로 OS/Data 디스크 결정
     * 
     * H, C, L 값이 동일할 때 T(Target) 값이 작은 디스크가 OS_DISK
     * 
     * @param DiskDto $disk1
     * @param DiskDto $disk2
     * @return DiskAssignmentDto
     */
    private function compareByHctl(DiskDto $disk1, DiskDto $disk2): DiskAssignmentDto
    {
        $hctl1 = $disk1->parseHctl();
        $hctl2 = $disk2->parseHctl();
        
        // HCTL 파싱 실패 시 첫 번째 디스크를 OS_DISK로
        if ($hctl1 === null || $hctl2 === null) {
            Log::warning('DiskSelectorService: HCTL parse failed - defaulting to first disk as OS_DISK');
            return new DiskAssignmentDto(osDisk: $disk1, dataDisk: $disk2);
        }
        
        Log::debug('DiskSelectorService: HCTL1: H=' . $hctl1['host'] . ' C=' . $hctl1['channel'] . 
            ' T=' . $hctl1['target'] . ' L=' . $hctl1['lun']);
        Log::debug('DiskSelectorService: HCTL2: H=' . $hctl2['host'] . ' C=' . $hctl2['channel'] . 
            ' T=' . $hctl2['target'] . ' L=' . $hctl2['lun']);
        
        // H, C, L 값이 동일한지 확인
        if ($hctl1['host'] === $hctl2['host'] && 
            $hctl1['channel'] === $hctl2['channel'] && 
            $hctl1['lun'] === $hctl2['lun']) {
            
            // Target 비교
            if ($hctl1['target'] < $hctl2['target']) {
                Log::info('DiskSelectorService: HCTL criterion - ' . $disk1->kernelName . 
                    ' = OS_DISK (Target ' . $hctl1['target'] . ' < ' . $hctl2['target'] . ')');
                return new DiskAssignmentDto(osDisk: $disk1, dataDisk: $disk2);
            }
            
            if ($hctl1['target'] > $hctl2['target']) {
                Log::info('DiskSelectorService: HCTL criterion - ' . $disk2->kernelName . 
                    ' = OS_DISK (Target ' . $hctl2['target'] . ' < ' . $hctl1['target'] . ')');
                return new DiskAssignmentDto(osDisk: $disk2, dataDisk: $disk1);
            }
            
            // Target도 같으면 첫 번째를 OS_DISK로
            Log::warning('DiskSelectorService: Target values identical - defaulting to first disk as OS_DISK');
            return new DiskAssignmentDto(osDisk: $disk1, dataDisk: $disk2);
        }
        
        // H, C, L 값이 다르면 HCTL 비교 불가
        Log::warning('DiskSelectorService: H/C/L values differ - HCTL comparison not possible');
        return new DiskAssignmentDto(osDisk: $disk1, dataDisk: $disk2);
    }
}

