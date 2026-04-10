<?php

namespace App\Mappers;

use App\Dto\PartitionDto;
use App\Dto\TemplateDto;
use App\Models\Template;
use App\Models\TemplatePartition;

final class TemplateMapper
{
    public function __construct(
        private readonly PartitionMapper $partitions,
    ) {}

    public function toDto(Template $template): TemplateDto
    {
        $template->loadMissing('partitions');

        $partitionDtos = $template->partitions
            ->values()
            ->map(fn (TemplatePartition $partition) => $this->partitions->toDto($partition))
            ->all();

        return new TemplateDto(
            templateId: (string) $template->id,
            name: $template->name,
            tag: $template->tag,
            createdAt: $template->created_at?->toIso8601String(),
            modifiedAt: $template->updated_at?->toIso8601String(),
            hostname: $template->hostname,
            partitions: $partitionDtos,
            packages: JsonFieldNormalizer::toPackagesDto($template->packages_json),
            network: JsonFieldNormalizer::toNetworkDto($template->network_json),
            rootPwd: $template->root_pwd,
            version: $template->version,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function templateAttributesFromDto(TemplateDto $dto): array
    {
        return [
            'name' => $dto->name,
            'tag' => $dto->tag,
            'hostname' => $dto->hostname,
            'root_pwd' => $dto->rootPwd,
            'version' => $dto->version,
            'packages_json' => JsonFieldNormalizer::packagesToDbJson($dto->packages),
            'network_json' => JsonFieldNormalizer::networkToDbJson($dto->network),
        ];
    }

    /**
     * Repository 파티션 diff용 — PartitionMapper.toDbRow 위임.
     *
     * @return array<string, mixed>
     */
    public function partitionToDbRow(PartitionDto $dto, int $templateId, int $sortOrder): array
    {
        return $this->partitions->toDbRow($dto, $templateId, $sortOrder);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function partitionsRowsFromDto(TemplateDto $dto, int $templateId): array
    {
        $rows = [];
        foreach (array_values($dto->partitions ?? []) as $index => $partition) {
            $rows[] = $this->partitions->toDbRow($partition, $templateId, $index);
        }

        return $rows;
    }
}
