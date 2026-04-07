<?php

namespace App\Mappers;

use App\Dto\PartitionDto;
use App\Models\TemplatePartition;

final class PartitionMapper
{
    public function toDto(TemplatePartition $partition): PartitionDto
    {
        return new PartitionDto(
            partitionId: (string) $partition->id,
            onDisk: $partition->on_disk,
            mountPoint: $partition->mount_point,
            size: (int) $partition->size_bytes,
            isGrow: (bool) $partition->is_grow,
            fileSystem: $partition->file_system,
            vgName: $partition->vg_name,
            lvName: $partition->lv_name,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDbRow(PartitionDto $dto, int $templateId, int $sortOrder): array
    {
        return [
            'template_id' => $templateId,
            'on_disk' => $dto->onDisk,
            'mount_point' => $dto->mountPoint,
            'size_bytes' => $dto->size,
            'is_grow' => $dto->isGrow,
            'file_system' => $dto->fileSystem,
            'vg_name' => $dto->vgName,
            'lv_name' => $dto->lvName,
            'sort_order' => $sortOrder,
        ];
    }
}
