<?php

namespace Tests\Feature;

use App\Dto\PartitionDto;
use App\Dto\TemplateDto;
use App\Repositories\TemplateRepository;
use App\Models\Template;
use App\Models\TemplatePartition;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function repository(): TemplateRepository
    {
        return app(TemplateRepository::class);
    }

    private function makePartition(
        ?string $partitionId,
        string $mountPoint,
        int $size,
        int $sortSeed = 0
    ): PartitionDto {
        return new PartitionDto(
            partitionId: $partitionId,
            onDisk: $sortSeed % 2 === 0 ? '__OS_DISK__' : '__DATA_DISK__',
            mountPoint: $mountPoint,
            size: $size,
            isGrow: false,
            fileSystem: 'ext4',
            vgName: null,
            lvName: null,
        );
    }

    private function makeTemplateDto(
        ?string $templateId,
        string $name,
        array $partitions
    ): TemplateDto {
        return new TemplateDto(
            templateId: $templateId,
            name: $name,
            tag: 'app',
            hostname: 'host.local',
            partitions: $partitions,
            packages: null,
            network: null,
            rootPwd: 'secret',
            version: '1.0.0',
        );
    }

    public function test_save_create_creates_template_and_partitions_with_sort_order_from_zero(): void
    {
        $repository = $this->repository();
        $name = 'tpl-create-case';
        $dto = $this->makeTemplateDto(
            templateId: null,
            name: $name,
            partitions: [
                $this->makePartition(null, '/boot', 1024, 0),
                $this->makePartition(null, '/', 2048, 1),
                $this->makePartition(null, '/data', 4096, 2),
            ],
        );

        $result = $repository->save($dto);

        $this->assertTrue($result['isNew']);

        $template = Template::where('name', $name)->firstOrFail();
        $this->assertDatabaseHas('templates', ['id' => $template->id, 'name' => $name]);
        $this->assertSame(3, TemplatePartition::where('template_id', $template->id)->count());

        $sortOrders = TemplatePartition::where('template_id', $template->id)
            ->orderBy('sort_order')
            ->pluck('sort_order')
            ->all();

        $this->assertSame([0, 1, 2], $sortOrders);
    }

    public function test_save_update_updates_existing_inserts_new_and_deletes_missing_partitions(): void
    {
        $repository = $this->repository();
        $name = 'tpl-diff-case';

        $createDto = $this->makeTemplateDto(
            templateId: null,
            name: $name,
            partitions: [
                $this->makePartition(null, '/boot', 1024, 0),
                $this->makePartition(null, '/', 2048, 1),
            ],
        );
        $repository->save($createDto);

        $template = Template::where('name', $name)->firstOrFail();
        $existing = TemplatePartition::where('template_id', $template->id)
            ->orderBy('sort_order')
            ->get();
        $firstId = (string) $existing[0]->id;
        $secondId = (string) $existing[1]->id;
        $lastKnownUpdatedAt = $template->updated_at;

        $updateDto = $this->makeTemplateDto(
            templateId: (string) $template->id,
            name: $name,
            partitions: [
                // 기존 firstId는 update
                $this->makePartition($firstId, '/boot', 8192, 0),
                // 신규 insert
                $this->makePartition(null, '/var', 4096, 1),
            ],
        );

        $result = $repository->save($updateDto, $lastKnownUpdatedAt);
        $this->assertFalse($result['isNew']);

        $this->assertDatabaseHas('template_partitions', [
            'id' => (int) $firstId,
            'template_id' => $template->id,
            'mount_point' => '/boot',
            'size_bytes' => 8192,
            'sort_order' => 0,
        ]);

        $this->assertDatabaseMissing('template_partitions', [
            'id' => (int) $secondId,
            'template_id' => $template->id,
        ]);

        $this->assertDatabaseHas('template_partitions', [
            'template_id' => $template->id,
            'mount_point' => '/var',
            'size_bytes' => 4096,
            'sort_order' => 1,
        ]);

        $sortOrders = TemplatePartition::where('template_id', $template->id)
            ->orderBy('sort_order')
            ->pluck('sort_order')
            ->all();
        $this->assertSame([0, 1], $sortOrders);
    }

    public function test_save_update_throws_exception_on_optimistic_lock_conflict(): void
    {
        $repository = $this->repository();
        $name = 'tpl-lock-case';

        $createDto = $this->makeTemplateDto(
            templateId: null,
            name: $name,
            partitions: [$this->makePartition(null, '/', 2048, 0)],
        );
        $repository->save($createDto);

        $template = Template::where('name', $name)->firstOrFail();
        $staleUpdatedAt = $template->updated_at;

        // 외부 수정으로 updated_at을 변경해 충돌 상태를 만든다.
        Template::whereKey($template->id)->update([
            'updated_at' => Carbon::instance($staleUpdatedAt)->addSecond(),
        ]);

        $updateDto = $this->makeTemplateDto(
            templateId: (string) $template->id,
            name: $name,
            partitions: [$this->makePartition(null, '/', 4096, 0)],
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Template was updated by another user or not found');

        $repository->save($updateDto, $staleUpdatedAt);
    }

    public function test_find_by_id_and_name_returns_template_when_exists(): void
    {
        $repository = $this->repository();
        $name = 'tpl-find-ok';
        $repository->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );
        $template = Template::where('name', $name)->firstOrFail();

        $byId = $repository->findById((string) $template->id);
        $byName = $repository->findByName($name);

        $this->assertNotNull($byId);
        $this->assertSame((string) $template->id, $byId->templateId);
        $this->assertSame($name, $byId->name);

        $this->assertNotNull($byName);
        $this->assertSame((string) $template->id, $byName->templateId);
        $this->assertSame($name, $byName->name);
    }

    public function test_find_by_id_and_name_returns_null_when_missing(): void
    {
        $repository = $this->repository();

        $this->assertNull($repository->findById('999999'));
        $this->assertNull($repository->findById('not-numeric'));
        $this->assertNull($repository->findByName('missing-template-name'));
    }

    public function test_delete_returns_true_when_deleted_and_false_when_missing(): void
    {
        $repository = $this->repository();
        $name = 'tpl-delete-case';
        $repository->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );
        $template = Template::where('name', $name)->firstOrFail();

        $this->assertTrue($repository->delete((string) $template->id));
        $this->assertDatabaseMissing('templates', ['id' => $template->id]);

        $this->assertFalse($repository->delete('999999'));
        $this->assertFalse($repository->delete('not-numeric'));
    }

    public function test_exists_returns_true_or_false_by_name(): void
    {
        $repository = $this->repository();
        $name = 'tpl-exists-case';
        $repository->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );

        $this->assertTrue($repository->exists($name));
        $this->assertFalse($repository->exists('missing-template-name'));
    }
}
