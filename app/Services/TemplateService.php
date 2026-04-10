<?php

namespace App\Services;


use DateTimeImmutable;
use DateTimeInterface;
use App\Dto\TemplateDto;
use App\Repositories\TemplateRepository;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use Illuminate\Support\Facades\Log;


/**
 * 템플릿 비즈니스 로직 서비스
 * 
 * 템플릿의 생성, 조회, 수정, 삭제 로직을 처리합니다.
 */
class TemplateService
{
    public function __construct(
        private TemplateRepository $repository
    ) {}

    /**
     * 템플릿 저장 (생성 또는 수정)
     * 
     * @param TemplateDto $templateDto
     * @return array ['isNew' => bool, 'template' => TemplateDto]
     * @throws TemplateStorageException
     */
    public function save(TemplateDto $templateDto, 
                        ?DateTimeInterface $lastKnownUpdatedAt = null): array {
        $now = date('Y-m-d H:i');
        $templateId = $templateDto->templateId;
        $existing = null;
        $oldFileName = null;

        // templateId가 있으면 기존 템플릿 조회 (이름 변경 감지용)
        if ($templateId !== null) {
            $existing = $this->repository->findByTemplateId($templateId);
            if ($existing !== null) {
                $oldFileName = $existing['_fileName'] ?? null;
            }
        }

        // 신규 여부 판단: templateId로 찾은 기존 템플릿이 없으면 신규
        $isNew = ($existing === null);

        $needNewPartitionIds = $this->countPartitionsNeedingNewId($templateDto->partitions);
        $shouldLock = ($isNew && $templateId === null) || $needNewPartitionIds > 0;
        if ($shouldLock) {
            $this->repository->lockForCreate();
        }

        try {
            // templateId 설정 (신규일 경우: 기존 JSON들의 templateId 최댓값 + 1)
            if ($isNew && $templateId === null) {
                $templateId = (string) $this->repository->getNextSequenceId();
            }

            // createdAt 설정 (신규일 경우만)
            $createdAt = $templateDto->createdAt;
            if ($isNew) {
                $createdAt = $now;
            } elseif ($createdAt === null && $existing !== null) {
                $createdAt = $existing['createdAt'] ?? $now;
            }

            // partitionId 설정 (글로벌 시퀀스: 전체 파티션 최댓값 기준)
            $partitions = $this->assignPartitionIds($templateDto->partitions);

            // 새 DTO 생성 (immutable)
            $finalDto = $templateDto->with(
                templateId: $templateId,
                createdAt: $createdAt,
                modifiedAt: $now,
                partitions: $partitions
            );

            // 이름이 변경되었으면 기존 파일 삭제
            if (!$isNew && $oldFileName !== null && $oldFileName !== $finalDto->name) {
                $this->repository->delete($oldFileName);
                Log::info('Deleted old template file due to rename: ' . $oldFileName . ' -> ' . $finalDto->name);
            }

            // 저장
            $result = $this->repository->save($finalDto);

            if (!$result) {
                throw new TemplateStorageException('Failed to save template: ' . $templateDto->name);
            }

            Log::info(($isNew ? 'Created' : 'Updated') . ' template: ' . $finalDto->name);

            return [
                'isNew' => $isNew,
                'template' => $finalDto,
            ];
        } finally {
            if ($shouldLock) {
                $this->repository->unlockForCreate();
            }
        }
    }

    /**
     * 새 partitionId가 필요한 파티션 개수 (null이거나 중복인 경우)
     */
    private function countPartitionsNeedingNewId(?array $partitions): int
    {
        if ($partitions === null || empty($partitions)) {
            return 0;
        }
        $seen = [];
        $count = 0;
        foreach ($partitions as $partition) {
            $id = $partition->partitionId !== null ? (string) $partition->partitionId : null;
            if ($id === null || in_array($id, $seen, true)) {
                $count++;
            }
            if ($id !== null) {
                $seen[] = $id;
            }
        }
        return $count;
    }

    /**
     * 파티션에 글로벌 unique partitionId 할당
     * 
     * 중복된 partitionId가 있으면 새로 할당하여 각 파티션마다 고유한 ID를 보장
     * 
     * @param array|null $partitions PartitionDto[]
     * @return array|null PartitionDto[]
     */
    private function assignPartitionIds(?array $partitions): ?array
    {
        if ($partitions === null || empty($partitions)) {
            return $partitions;
        }

        $needNewCount = $this->countPartitionsNeedingNewId($partitions);
        $nextIds = $needNewCount > 0 ? $this->repository->getNextPartitionSequenceIds($needNewCount) : [];
        $nextIndex = 0;

        $result = [];
        $usedIds = [];
        foreach ($partitions as $partition) {
            $currentPartitionId = $partition->partitionId !== null ? (string) $partition->partitionId : null;

            if ($currentPartitionId === null || in_array($currentPartitionId, $usedIds, true)) {
                $newId = (string) $nextIds[$nextIndex++];
                Log::debug('TemplateService: Assigning new partitionId ' . $newId . ' to partition: ' . $partition->mountPoint);
                $result[] = $partition->with(partitionId: $newId);
                $usedIds[] = $newId;
            } else {
                Log::debug('TemplateService: Keeping existing partitionId ' . $currentPartitionId . ' for partition: ' . $partition->mountPoint);
                $result[] = $partition;
                $usedIds[] = $currentPartitionId;
            }
        }

        Log::debug('TemplateService: Assigned partitionIds: ' . implode(', ', $usedIds));

        return $result;
    }

    /**
     * 모든 템플릿 조회
     * 
     * @return TemplateDto[]
     * @throws TemplateStorageException
     */
    public function findAll(): array
    {
        try {
            $templates = $this->repository->findAll();
            
            return array_map(
                fn(array $data) => TemplateDto::fromArray($data),
                $templates
            );
        } catch (\Exception $e) {
            Log::error('Failed to get templates: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to retrieve templates: ' . $e->getMessage());
        }
    }

    /**
     * templateId로 템플릿 조회
     * 
     * @param string $templateId
     * @return TemplateDto
     * @throws TemplateNotFoundException
     */
    public function findById(string $templateId): TemplateDto
    {
        $data = $this->repository->findByTemplateId($templateId);
        
        if ($data === null) {
            throw TemplateNotFoundException::byId($templateId);
        }
        
        return TemplateDto::fromArray($data);
    }

    /**
     * 이름으로 템플릿 조회
     * 
     * @param string $name
     * @return TemplateDto|null
     */
    public function findByName(string $name): ?TemplateDto
    {
        $data = $this->repository->findByName($name);
        
        if ($data === null) {
            return null;
        }
        
        return TemplateDto::fromArray($data);
    }

    /**
     * 템플릿 삭제
     * 
     * @param string $name
     * @throws TemplateNotFoundException
     * @throws TemplateStorageException
     */
    public function delete(string $name): void
    {
        if (!$this->repository->exists($name)) {
            throw TemplateNotFoundException::byName($name);
        }
        
        $result = $this->repository->delete($name);
        
        if (!$result) {
            throw new TemplateStorageException('Failed to delete template: ' . $name);
        }
        
        Log::info('Deleted template: ' . $name);
    }

    /**
     * 템플릿 존재 여부 확인
     * 
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool
    {
        return $this->repository->exists($name);
    }
}

