<?php

namespace Tests\Feature;

use App\Dto\PartitionDto;
use App\Dto\TemplateDto;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use App\Models\Template;
use App\Services\TemplateService;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): TemplateService
    {
        return app(TemplateService::class);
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

    public function test_find_all_returns_empty_list_when_no_templates(): void
    {
        $this->assertSame([], $this->service()->findAll());
    }

    public function test_find_all_returns_all_templates_as_dtos(): void
    {
        $service = $this->service();
        $name = 'svc-find-all-1';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );

        $all = $service->findAll();
        $this->assertCount(1, $all);
        $this->assertSame($name, $all[0]->name);
    }

    public function test_find_by_id_returns_dto_or_throws_not_found(): void
    {
        $service = $this->service();
        $name = 'svc-find-by-id';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 2048, 0)])
        );
        $id = (string) Template::where('name', $name)->firstOrFail()->id;

        $dto = $service->findById($id);
        $this->assertSame($id, $dto->templateId);
        $this->assertSame($name, $dto->name);

        $this->expectException(TemplateNotFoundException::class);
        $service->findById('999999');
    }

    public function test_find_by_name_returns_null_when_missing(): void
    {
        $this->assertNull($this->service()->findByName('missing-svc-name'));
    }

    public function test_find_by_name_returns_dto_when_exists(): void
    {
        $service = $this->service();
        $name = 'svc-find-by-name';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );

        $dto = $service->findByName($name);
        $this->assertNotNull($dto);
        $this->assertSame($name, $dto->name);
    }

    public function test_exists_returns_true_or_false(): void
    {
        $service = $this->service();
        $name = 'svc-exists';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );

        $this->assertTrue($service->exists($name));
        $this->assertFalse($service->exists('svc-exists-missing'));
    }

    public function test_delete_removes_template_by_name(): void
    {
        $service = $this->service();
        $name = 'svc-delete';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );
        $id = Template::where('name', $name)->firstOrFail()->id;

        $service->delete($name);

        $this->assertDatabaseMissing('templates', ['id' => $id]);
    }

    public function test_delete_throws_not_found_when_name_missing(): void
    {
        $this->expectException(TemplateNotFoundException::class);
        $this->service()->delete('no-such-template');
    }

    public function test_save_create_returns_is_new_and_template_with_id(): void
    {
        $service = $this->service();
        $name = 'svc-save-create';
        $dto = $this->makeTemplateDto(
            null,
            $name,
            [$this->makePartition(null, '/', 2048, 0)]
        );

        $result = $service->save($dto);

        $this->assertTrue($result['isNew']);
        $this->assertNotNull($result['template']->templateId);
        $this->assertSame($name, $result['template']->name);
        $this->assertDatabaseHas('templates', ['name' => $name]);
    }

    public function test_save_update_returns_is_new_false_and_updates_row(): void
    {
        $service = $this->service();
        $name = 'svc-save-update';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 1024, 0)])
        );
        $template = Template::where('name', $name)->firstOrFail();
        $lastKnown = $template->updated_at;

        $updateDto = $this->makeTemplateDto(
            (string) $template->id,
            $name,
            [$this->makePartition(null, '/', 4096, 0)]
        );

        $result = $service->save($updateDto, $lastKnown);

        $this->assertFalse($result['isNew']);
        $this->assertSame((string) $template->id, $result['template']->templateId);
    }

    public function test_save_update_maps_optimistic_lock_failure_to_template_storage_exception(): void
    {
        $service = $this->service();
        $name = 'svc-save-lock';
        $service->save(
            $this->makeTemplateDto(null, $name, [$this->makePartition(null, '/', 2048, 0)])
        );
        $template = Template::where('name', $name)->firstOrFail();
        $stale = $template->updated_at;

        Template::whereKey($template->id)->update([
            'updated_at' => Carbon::instance($stale)->addSecond(),
        ]);

        $updateDto = $this->makeTemplateDto(
            (string) $template->id,
            $name,
            [$this->makePartition(null, '/', 4096, 0)]
        );

        $this->expectException(TemplateStorageException::class);
        $this->expectExceptionMessageMatches('/updated by another user|not found/');
        $service->save($updateDto, $stale);
    }

    public function test_parse_last_known_update_at_null_and_valid_and_invalid(): void
    {
        $service = $this->service();

        $this->assertNull($service->parseLastKnownUpdateAt(null));
        $this->assertNull($service->parseLastKnownUpdateAt(''));
        $this->assertNull($service->parseLastKnownUpdateAt('   '));

        $parsed = $service->parseLastKnownUpdateAt('2026-01-15T12:00:00Z');
        $this->assertInstanceOf(DateTimeInterface::class, $parsed);

        $this->expectException(TemplateStorageException::class);
        $service->parseLastKnownUpdateAt('not-a-date');
    }
}