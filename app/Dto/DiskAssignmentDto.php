<?php

namespace App\Dto;

/**
 * 디스크 할당 결과 DTO
 * 
 * OS 디스크와 Data 디스크 할당 결과를 나타냅니다.
 */
final class DiskAssignmentDto
{
    public function __construct(
        public readonly DeployTargetDiskDto $osDisk,
        public readonly ?DeployTargetDiskDto $dataDisk = null,
    ) {}

    /**
     * Data 디스크가 있는지 확인
     */
    public function hasDataDisk(): bool
    {
        return $this->dataDisk !== null;
    }

    /**
     * OS 디스크의 by-id 경로 반환
     * 
     * @return string /dev/disk/by-id/xxx 형식
     */
    public function getOsDiskPath(): string
    {
        return $this->getDiskPath($this->osDisk);
    }

    /**
     * Data 디스크의 by-id 경로 반환
     * 
     * @return string|null /dev/disk/by-id/xxx 형식 또는 null
     */
    public function getDataDiskPath(): ?string
    {
        if ($this->dataDisk === null) {
            return null;
        }
        return $this->getDiskPath($this->dataDisk);
    }

    /**
     * 디스크의 by-id 경로 선택
     * 
     * 우선순위:
     * 1. WWID 형식 (scsi-32hex, scsi-16hex)
     * 2. WWN 형식 (wwn-0x...)
     * 3. 기타 scsi-로 시작하는 이름
     * 4. 첫 번째 이름
     */
    private function getDiskPath(DeployTargetDiskDto $disk): string
    {
        $byIdNames = $disk->byIdNames;

        if (empty($byIdNames)) {
            // by-id가 없으면 kernel name 사용 (fallback)
            return '/dev/' . $disk->kernelName;
        }

        $selectedName = $this->selectBestByIdName($byIdNames);
        return '/dev/disk/by-id/' . $selectedName;
    }

    /**
     * 최적의 by-id 이름 선택
     */
    private function selectBestByIdName(array $byIdNames): string
    {
        $priority1 = []; // WWID 형식 (scsi-32hex or scsi-16hex)
        $priority2 = []; // WWN 형식 (wwn-xxx)
        $priority3 = []; // WWID 형식이 아닌 scsi-xxx

        foreach ($byIdNames as $name) {
            // 1순위: WWID 형식 확인
            if (preg_match('/^scsi-[0-9a-f]{32}$/', $name) ||
                preg_match('/^scsi-[0-9a-f]{16}$/', $name) ||
                preg_match('/^scsi-[356][0-9a-f]{15}$/', $name) ||
                preg_match('/^scsi-[356][0-9a-f]{31}$/', $name)) {
                $priority1[] = $name;
            }
            // 2순위: WWN 형식
            elseif (preg_match('/^wwn-0x[0-9a-f]+$/', $name)) {
                $priority2[] = $name;
            }
            // 3순위: WWID 형식이 아닌 scsi-xxx
            elseif (str_starts_with($name, 'scsi-')) {
                $priority3[] = $name;
            }
        }

        // 우선순위에 따라 반환
        if (!empty($priority1)) {
            return $priority1[0];
        }
        if (!empty($priority2)) {
            return $priority2[0];
        }
        if (!empty($priority3)) {
            return $priority3[0];
        }

        // 아무것도 없으면 첫 번째 항목 반환
        return $byIdNames[0];
    }

    /**
     * DTO를 배열로 변환
     */
    public function toArray(): array
    {
        return [
            'osDisk' => $this->osDisk->toArray(),
            'dataDisk' => $this->dataDisk?->toArray(),
            'osDiskPath' => $this->getOsDiskPath(),
            'dataDiskPath' => $this->getDataDiskPath(),
        ];
    }
}

