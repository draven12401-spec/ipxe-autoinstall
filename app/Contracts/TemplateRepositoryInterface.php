<?php

namespace App\Contracts;

use App\Dto\TemplateDto;

interface TemplateRepositoryInterface
{
    /** @return list<TemplateDto> */
    public function findAll(): array;

    public function findById(string $templateId): ?TemplateDto;

    public function findByName(string $name): ?TemplateDto;

    public function exists(string $name): bool;

    /** 
     * Create / Update
     * @return array{isNew: bool, template: TemplateDto}
     */
    public function save(TemplateDto $templateDto, ?\DateTimeInterface $expectedUpdatedAt = null): array;

    public function delete(string $name): bool;
}
