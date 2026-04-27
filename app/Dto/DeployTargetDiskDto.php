<?php

namespace App\Dto;

/**
 * 배포 대상 디스크 정보 DTO
 *
 * lsblk + by-id 정보를 결합한 디스크 정보를 나타냅니다.
 */
final class DeployTargetDiskDto
{
    public function __construct(
        public readonly string $kernelName,      // sda, sdb, nvme0n1, ...
        public readonly int $sizeByte,           // 디스크 크기 (바이트)
        public readonly ?string $hctl = null,    // SCSI 주소 (H:C:T:L 형식, 예: 0:0:0:0)
        public readonly array $byIdNames = [],   // by-id 이름들 (scsi-xxx, wwn-xxx 등)
    ) {}

    /**
     * 배열에서 DeployTargetDiskDto 생성
     */
    public static function fromArray(array $data): self
    {
        return new self(
            kernelName: $data['kernelName'],
            sizeByte: (int) $data['sizeByte'],
            hctl: $data['hctl'] ?? null,
            byIdNames: $data['byIdNames'] ?? [],
        );
    }

    /**
     * DTO를 배열로 변환
     */
    public function toArray(): array
    {
        return [
            'kernelName' => $this->kernelName,
            'sizeByte' => $this->sizeByte,
            'hctl' => $this->hctl,
            'byIdNames' => $this->byIdNames,
        ];
    }

    /**
     * HCTL 파싱하여 배열로 반환
     *
     * @return array|null [host, channel, target, lun] 또는 null
     */
    public function parseHctl(): ?array
    {
        if ($this->hctl === null || $this->hctl === '') {
            return null;
        }

        $parts = explode(':', $this->hctl);
        if (count($parts) !== 4) {
            return null;
        }

        return [
            'host' => (int) $parts[0],
            'channel' => (int) $parts[1],
            'target' => (int) $parts[2],
            'lun' => (int) $parts[3],
        ];
    }

    /**
     * 가상/특수 디바이스인지 확인
     */
    public function isVirtualDevice(): bool
    {
        $virtualPatterns = [
            '/^sr/',      // CD-ROM (sr0, sr1, ...)
            '/^loop/',    // Loop device (loop0, loop1, ...)
            '/^fd/',      // Floppy disk
            '/^zram/',    // Compressed RAM disk
            '/^dm-/',     // Device Mapper
        ];

        foreach ($virtualPatterns as $pattern) {
            if (preg_match($pattern, $this->kernelName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * USB 장치인지 확인 (by-id 이름 기준)
     */
    public function isUsbDevice(): bool
    {
        foreach ($this->byIdNames as $byIdName) {
            if (str_starts_with($byIdName, 'usb-')) {
                return true;
            }
        }
        return false;
    }

    /**
     * 유효한 디스크인지 확인 (가상/USB 제외)
     */
    public function isValidDisk(): bool
    {
        return !$this->isVirtualDevice()
            && !$this->isUsbDevice()
            && !empty($this->byIdNames);
    }
}
