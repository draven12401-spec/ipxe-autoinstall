<?php

namespace Tests\Unit\Mappers;

use App\Dto\PartitionDto;
use App\Mappers\PartitionMapper;
use App\Models\TemplatePartition;
use PHPUnit\Framework\TestCase;

class PartitionMapperTest extends TestCase
{
    private PartitionMapper $mapper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mapper = new PartitionMapper();
    }

    public function test_toDto_maps_model_columns_to_partition_dto(): void
    {
        $model = new TemplatePartition([
            'template_id' => 1,
            'on_disk' => '__OS_DISK__',
            'mount_point' => '/',
            'size_bytes' => 1_073_741_824,
            'is_grow' => true,
            'file_system' => 'xfs',
            'vg_name' => null,
            'lv_name' => null,
        ]);
        $model->id = 42;

        $dto = $this->mapper->toDto($model);

        $this->assertSame('42', $dto->partitionId);
        $this->assertSame('__OS_DISK__', $dto->onDisk);
        $this->assertSame('/', $dto->mountPoint);
        $this->assertSame(1_073_741_824, $dto->size);
        $this->assertTrue($dto->isGrow);
        $this->assertSame('xfs', $dto->fileSystem);
        $this->assertNull($dto->vgName);
        $this->assertNull($dto->lvName);
    }

    public function test_toDbRow_maps_partition_dto_and_sort_order(): void
    {
        $dto = new PartitionDto(
            partitionId: null,
            onDisk: '__DATA_DISK__',
            mountPoint: '/var',
            size: 2_000,
            isGrow: false,
            fileSystem: 'ext4',
            vgName: 'vg0',
            lvName: 'lv_var',
        );

        $row = $this->mapper->toDbRow($dto, 7, 3);

        $this->assertSame([
            'template_id' => 7,
            'on_disk' => '__DATA_DISK__',
            'mount_point' => '/var',
            'size_bytes' => 2_000,
            'is_grow' => false,
            'file_system' => 'ext4',
            'vg_name' => 'vg0',
            'lv_name' => 'lv_var',
            'sort_order' => 3,
        ], $row);
    }
}
