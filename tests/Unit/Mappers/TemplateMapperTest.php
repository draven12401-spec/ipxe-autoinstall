<?php

namespace Tests\Unit\Mappers;

use App\Dto\PartitionDto;
use App\Dto\TemplateDto;
use App\Mappers\PartitionMapper;
use App\Mappers\TemplateMapper;
use App\Models\Template;
use App\Models\TemplatePartition;
use PHPUnit\Framework\TestCase;

class TemplateMapperTest extends TestCase
{
    private TemplateMapper $mapper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mapper = new TemplateMapper(new PartitionMapper());
    }

    public function test_toDto_maps_template_fields_and_null_json_to_null_dtos(): void
    {
        $template = new Template([
            'name' => 'tpl-a',
            'tag' => 'web',
            'hostname' => 'h1',
            'root_pwd' => 'secret',
            'version' => '1.0',
        ]);
        $template->id = 9;
        $template->packages_json = null;
        $template->network_json = null;
        $template->setRelation('partitions', collect());

        $dto = $this->mapper->toDto($template);

        $this->assertSame('9', $dto->templateId);
        $this->assertSame('tpl-a', $dto->name);
        $this->assertSame('web', $dto->tag);
        $this->assertSame('h1', $dto->hostname);
        $this->assertSame('secret', $dto->rootPwd);
        $this->assertSame('1.0', $dto->version);
        $this->assertNull($dto->packages);
        $this->assertNull($dto->network);
        $this->assertSame([], $dto->partitions);
    }

    public function test_toDto_empty_json_arrays_normalize_to_null_dtos(): void
    {
        $template = new Template([
            'name' => 'tpl-b',
            'tag' => 'app',
        ]);
        $template->id = 1;
        $template->packages_json = [];
        $template->network_json = [];
        $template->setRelation('partitions', collect());

        $dto = $this->mapper->toDto($template);

        $this->assertNull($dto->packages);
        $this->assertNull($dto->network);
    }

    public function test_toDto_maps_partitions_via_partition_mapper(): void
    {
        $template = new Template([
            'name' => 'tpl-c',
            'tag' => 'db',
        ]);
        $template->id = 3;
        $template->setRelation('partitions', collect([
            new TemplatePartition([
                'template_id' => 3,
                'on_disk' => '__OS_DISK__',
                'mount_point' => '/',
                'size_bytes' => 100,
                'is_grow' => false,
                'file_system' => 'ext4',
                'vg_name' => null,
                'lv_name' => null,
            ]),
        ]));
        $template->partitions[0]->id = 100;

        $dto = $this->mapper->toDto($template);

        $this->assertCount(1, $dto->partitions);
        $this->assertSame('100', $dto->partitions[0]->partitionId);
        $this->assertSame(100, $dto->partitions[0]->size);
    }

    public function test_template_attributes_from_dto_maps_root_fields_and_json_placeholders(): void
    {
        $dto = new TemplateDto(
            templateId: null,
            name: 'n',
            tag: 'app',
            hostname: 'host',
            partitions: null,
            packages: null,
            network: null,
            rootPwd: 'pwd',
            version: 'v2',
        );

        $attrs = $this->mapper->templateAttributesFromDto($dto);

        $this->assertSame([
            'name' => 'n',
            'tag' => 'app',
            'hostname' => 'host',
            'root_pwd' => 'pwd',
            'version' => 'v2',
            'packages_json' => null,
            'network_json' => null,
        ], $attrs);
    }

    public function test_partitions_rows_from_dto_assigns_zero_based_sort_order(): void
    {
        $p0 = new PartitionDto(
            partitionId: null,
            onDisk: '__OS_DISK__',
            mountPoint: '/',
            size: 10,
            isGrow: false,
            fileSystem: 'ext4',
        );
        $p1 = new PartitionDto(
            partitionId: null,
            onDisk: '__DATA_DISK__',
            mountPoint: '/data',
            size: 20,
            isGrow: false,
            fileSystem: 'xfs',
        );

        $dto = new TemplateDto(
            templateId: null,
            name: 'x',
            tag: 'web',
            partitions: [$p0, $p1],
        );

        $rows = $this->mapper->partitionsRowsFromDto($dto, 5);

        $this->assertCount(2, $rows);
        $this->assertSame(0, $rows[0]['sort_order']);
        $this->assertSame(1, $rows[1]['sort_order']);
        $this->assertSame(5, $rows[0]['template_id']);
        $this->assertSame(5, $rows[1]['template_id']);
        $this->assertSame('/', $rows[0]['mount_point']);
        $this->assertSame('/data', $rows[1]['mount_point']);
    }

    public function test_partitions_rows_from_dto_with_null_partitions_yields_empty_list(): void
    {
        $dto = new TemplateDto(
            templateId: null,
            name: 'x',
            tag: 'app',
            partitions: null,
        );

        $this->assertSame([], $this->mapper->partitionsRowsFromDto($dto, 1));
    }
}
