<?php

namespace App\Dto\Partition;

use App\Utils\InputNormalizer;

final class PartitionDto
{
    public function __construct(
        public readonly ?string $partitionId = null,
        public readonly string $onDisk,          // __OS_DISK__ or __DATA_DISK__
        public readonly string $mountPoint,      // /boot, /boot/efi, swap, /home, ...
        public readonly int $size,               // unit: byte
        public readonly bool $isGrow,            // true/false
        public readonly string $fileSystem,      // ext4, xfs, swap ...
        public readonly ?string $vgName = null,
        public readonly ?string $lvName = null
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        // onDisk는 반드시 __OS_DISK__ 또는 __DATA_DISK__
        if (!in_array($this->onDisk, ['__OS_DISK__', '__DATA_DISK__'], true)) {
            throw new \InvalidArgumentException(
                'onDisk must be one of: __OS_DISK__, __DATA_DISK__. Got: ' . $this->onDisk
            );
        }

        // swap fs면 mountPoint는 swap
        if ($this->fileSystem === 'swap' && $this->mountPoint !== 'swap') {
            throw new \InvalidArgumentException(
                'When fileSystem is swap, mountPoint must be "swap". Got: ' . $this->mountPoint
            );
        }

        // LVM이면 vg/lv 둘 다 있어야 함 (둘 중 하나만 있으면 에러)
        $hasVg = $this->vgName !== null;
        $hasLv = $this->lvName !== null;
        if ($hasVg !== $hasLv) {
            throw new \InvalidArgumentException(
                'Both vgName and lvName must be provided together for LVM partitions.'
            );
        }

        // swap은 grow 불가
        if ($this->fileSystem === 'swap' && $this->isGrow) {
            throw new \InvalidArgumentException('Swap partition cannot use auto-grow feature.');
        }

        // 정책(선택): grow면 size 0 허용, non-grow면 size가 0보다 커야 함
        // 필요하면 켜고 쓰면 됨.
        // if (!$this->isGrow && $this->size <= 0) {
        //     throw new \InvalidArgumentException('size must be > 0 when isGrow is false.');
        // }
    }

    // JSON Array -> Domain Object (Client -> Server)
    public static function fromArray(array $data): self
    {
        $partitionId = InputNormalizer::strOrNull($data, 'partitionId');
        $onDisk = InputNormalizer::strOrDefault($data, 'onDisk', '__OS_DISK__');
        $mountPoint = InputNormalizer::strOrNull($data, 'mountPoint');
        if ($mountPoint === null) {
            throw new \InvalidArgumentException('mountPoint is required and cannot be empty.');
        }
        $size = InputNormalizer::intOrDefault($data, 'size', 0);
        $isGrow = InputNormalizer::boolOrDefault($data, 'isGrow', false);
        $fileSystem = strtolower(InputNormalizer::strOrDefault($data, 'fileSystem', 'ext4'));
        $vgName = InputNormalizer::strOrNull($data, 'vgName');
        $lvName = InputNormalizer::strOrNull($data, 'lvName');

        return new self(
            partitionId: $partitionId,
            onDisk: $onDisk,
            mountPoint: $mountPoint,
            size: $size,
            isGrow: $isGrow,
            fileSystem: $fileSystem,
            vgName: $vgName,
            lvName: $lvName,
        );
    }

    // Domain Object -> JSON Array (Server -> Client)
    public function toArray(): array
    {
        return [
            'partitionId' => $this->partitionId,
            'onDisk' => $this->onDisk,
            'mountPoint' => $this->mountPoint,
            'size' => $this->size,
            'isGrow' => $this->isGrow,
            'fileSystem' => $this->fileSystem,
            'vgName' => $this->vgName,
            'lvName' => $this->lvName,
        ];
    }

    // helper method for __construct() (Immutable)
    public function with(
        ?string $partitionId = null,
        ?string $onDisk = null,
        ?string $mountPoint = null,
        ?int $size = null,
        ?bool $isGrow = null,
        ?string $fileSystem = null,
        ?string $vgName = null,
        ?string $lvName = null
    ): self {
        return new self(
            partitionId: $partitionId ?? $this->partitionId,
            onDisk: $onDisk ?? $this->onDisk,
            mountPoint: $mountPoint ?? $this->mountPoint,
            size: $size ?? $this->size,
            isGrow: $isGrow ?? $this->isGrow,
            fileSystem: $fileSystem ?? $this->fileSystem,
            vgName: $vgName ?? $this->vgName,
            lvName: $lvName ?? $this->lvName,
        );
    }
}
