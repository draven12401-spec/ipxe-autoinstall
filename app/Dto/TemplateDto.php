<?php

namespace App\Dto\Template;

use App\Dto\Partition\PartitionDto;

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
        public readonly ?string $rootPwd = null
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
        );
    }

    // Domain Object -> JSON Array (Server -> Client)
    public function toArray(): array {
        $result = [
            'templateId' => $this->templateId,
            'name' => $this->name,
            'tag' => $this->tag,
        ];

        if ($this->createdAt !== null) {
            $result['createdAt'] = $this->createdAt;
        }

        if ($this->modifiedAt !== null) {
            $result['modifiedAt'] = $this->modifiedAt;
        }

        if ($this->hostname !== null) {
            $result['hostname'] = $this->hostname;
        }

        if ($this->partitions !== null) {
            $result['partitions'] = array_map(
                fn($partition) => $partition->toArray(),
                $this->partitions
            );
        }

        if ($this->packages !== null) {
            $result['packages'] = $this->packages->toArray();
        }

        if ($this->network !== null) {
            $result['network'] = $this->network->toArray();
        }

        if ($this->rootPwd !== null) {
            $result['rootPwd'] = $this->rootPwd;
        }

        return $result;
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
        ?string $rootPwd = null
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
            rootPwd: $rootPwd ?? $this->rootPwd
        );
    }
}