<?php

namespace App\Dto;

use App\Dto\PartitionDto;

final class TemplateDto {
    public function __construct(
        public readonly ?string $templateId = null,
        public readonly string $name, 
        public readonly string $tag,
        public readonly ?string $createdAt = null,
        public readonly ?string $modifiedAt = null,       
        public readonly ?string $hostname = null, 
        public readonly ?array $partitions = null,  // PartitionDto[]
        public readonly ?PackagesDto $packages = null, 
        public readonly ?NetworkDto $network = null, 
        public readonly ?string $rootPwd = null,
        public readonly ?string $version = null  // OS version (read-only, for display)
    ) {
        $this->validate();
    }

    private function validate(): void {
        if (empty($this->name)) {
            throw new \InvalidArgumentException('Template name is required');
        }

        if (!in_array($this->tag, ['db', 'web', 'app'])) {
            throw new \InvalidArgumentException(
                'Tag must be one of: db, web, app. Got: ' . $this->tag);
        }   
    }

    // JSON Array -> Domain Object (Client -> Server)
    public static function fromArray(array $data): self {
        $partitions = null;
        if (isset($data['partitions']) && is_array($data['partitions'])) {
            $partitions = array_map(
                fn($partition) => PartitionDto::fromArray($partition),
                $data['partitions']
            );
        }

        $packages = null;
        if (isset($data['packages']) && is_array($data['packages'])) {
            $packages = PackagesDto::fromArray($data['packages']);
        }

        $network = null;
        if (isset($data['network']) && is_array($data['network'])) {
            $network = NetworkDto::fromArray($data['network']);
        }

        return new self(
            templateId: $data['templateId'] ?? null,
            name: $data['name'],
            tag: $data['tag'] ?? 'app',
            createdAt: $data['createdAt'] ?? null,
            modifiedAt: $data['modifiedAt'] ?? null,
            hostname: $data['hostname'] ?? null,
            partitions: $partitions,
            packages: $packages,
            network: $network,
            rootPwd: $data['rootPwd'] ?? null,
            version: $data['version'] ?? null,
        );
    }

    // Domain Object -> JSON Array (Server -> Client)
    // Full 방식: 모든 필드를 명시적으로 포함 (null 포함)
    public function toArray(): array {
        return [
            'templateId' => $this->templateId,
            'name' => $this->name,
            'tag' => $this->tag,
            'createdAt' => $this->createdAt,
            'modifiedAt' => $this->modifiedAt,
            'hostname' => $this->hostname,
            'partitions' => $this->partitions !== null
                ? array_map(fn($partition) => $partition->toArray(), $this->partitions)
                : [],
            'packages' => $this->packages?->toArray(),
            'network' => $this->network?->toArray(),
            'rootPwd' => $this->rootPwd,
            'version' => $this->version,
        ];
    }

    // helper method for __construct() (Immutable)
    public function with(
        ?string $templateId = null,
        ?string $name = null, 
        ?string $tag = null, 
        ?string $createdAt = null, 
        ?string $modifiedAt = null, 
        ?string $hostname = null, 
        ?array $partitions = null,  // PartitionDto[]
        ?PackagesDto $packages = null, 
        ?NetworkDto $network = null, 
        ?string $rootPwd = null,
        ?string $version = null
    ): self {
        return new self(
            templateId: $templateId ?? $this->templateId,
            name: $name ?? $this->name,
            tag: $tag ?? $this->tag,
            createdAt: $createdAt ?? $this->createdAt,
            modifiedAt: $modifiedAt ?? $this->modifiedAt,
            hostname: $hostname ?? $this->hostname,
            partitions: $partitions ?? $this->partitions,
            packages: $packages ?? $this->packages,
            network: $network ?? $this->network,
            rootPwd: $rootPwd ?? $this->rootPwd,
            version: $version ?? $this->version
        );
    }
}