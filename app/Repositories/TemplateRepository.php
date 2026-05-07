<?php

namespace App\Repositories;


use Carbon\Carbon;
use DateTimeInterface;
use App\Contracts\TemplateRepositoryInterface;
use App\Models\Template;
use App\Models\TemplatePartition;
use App\Mappers\TemplateMapper;
use App\Dto\TemplateDto;
use App\Dto\PartitionDto;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * DB Based Template Repository
 *
 * Template Eloquent Model & Partition Sync
 */
class TemplateRepository implements TemplateRepositoryInterface
{
    /**
     * @param TemplateMapper $mapper 엔티티 ↔ DTO 매핑
     */
    public function __construct(
        private readonly TemplateMapper $mapper,
    ) {}

    /* 
    * 페이지네이션 처리
    * @param int $perPage
    * @param int $page
    * @return LengthAwarePaginator
    */
    public function paginate(int $perPage, int $page = 1): LengthAwarePaginator
    {
        $paginator = Template::with('partitions')
            ->orderbyDesc('updated_at')
            ->paginate($perPage, ['*'], 'page', $page);

        return $paginator->through(
            fn (Template $template) => $this->mapper->toDto($template)
        );
    }


    /**
     * 저장된 모든 템플릿을 조회.
     *
     * @return list<TemplateDto>
     */
    public function findAll(): array
    {
        $models = Template::with('partitions')
            ->orderByDesc('updated_at')
            ->get();

        return $models
            ->map(fn (Template $template) => $this->mapper->toDto($template))
            ->all();
    } // findAll()

    /**
     * PK(templateId)로 템플릿을 조회.
     *
     * @param string $templateId
     * @return TemplateDto|null 숫자가 아니거나 없으면 null
     */
    public function findById(string $templateId): ?TemplateDto
    {
        if (!ctype_digit($templateId)) {
            return null;
        }

        $template = Template::with('partitions')->find((int) $templateId);

        return $template ? $this->mapper->toDto($template) : null;
    } // findById()

    /**
     * 이름으로 템플릿을 조회.
     *
     * @param string $name
     * @return TemplateDto|null
     */
    public function findByName(string $name): ?TemplateDto
    {
        $template = Template::with('partitions')->where('name', $name)->first();

        return $template ? $this->mapper->toDto($template) : null;
    } // findByName()

    /**
     * 이름으로 템플릿 존재 여부를 반환.
     *
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool
    {
        return Template::where('name', $name)->exists();
    } // exists()

    /**
     * PK(templateId)로 템플릿을 삭제.
     *
     * @param string $templateId
     * @return bool 삭제 성공 여부
     */
    public function delete(string $templateId): bool
    {
        if (!ctype_digit($templateId)) {
            return false;
        }

        return (bool) DB::transaction(function () use ($templateId) {
            $template = Template::find((int) $templateId);
            if ($template === null) {
                return false;
            }
            // FK cascade delete
            $template->delete();

            return true;
        });
    } // delete()

    /**
     * 템플릿을 저장. (신규 생성 또는 수정)
     *
     * create : templateId 비어 있음 → INSERT 후 PK 반영
     * update : templateId 있음 → UPDATE + 낙관적 잠금 + 파티션 diff
     *
     * @param TemplateDto $templateDto
     * @param DateTimeInterface|null $lastKnownUpdatedAt 수정 시 낙관적 잠금 기준 시각
     * @return array{isNew: bool}
     */
    public function save(TemplateDto $templateDto,
                        ?DateTimeInterface $lastKnownUpdatedAt = null): array {
        return DB::transaction(function () use ($templateDto, $lastKnownUpdatedAt) {
            $isNew = $templateDto->templateId === null || $templateDto->templateId === '';

            // Create
            if ($isNew) {
                $template = new Template(); // Eloquent Model
                $template->fill($this->mapper->templateAttributesFromDto($templateDto));
                $template->save();

                // TODO. (private function)
                $this->syncPartitions($template->id, $templateDto->partitions ?? [], []);

                $template->load('partitions');

                return [
                    'isNew' => true,
                ];
            }

            // Update
            $templateId = (int) $templateDto->templateId;
            $data = $this->mapper->templateAttributesFromDto($templateDto);
            $data['updated_at'] = now();

            if ($lastKnownUpdatedAt === null) {
                throw new \RuntimeException('Missing lastKnownUpdatedAt for optimistic lock.');
            }

            $affected = Template::where('id', $templateId)
                ->where('updated_at', Carbon::instance($lastKnownUpdatedAt))
                ->update($data);

            if ($affected === 0) {
                throw new \RuntimeException("Template was updated by another user or not found: " . $templateId);
            }

            $existingPartitionIds = TemplatePartition::where('template_id', $templateId)
                ->pluck('id')
                ->map(fn ($value) => (int) $value)
                ->all();

            $this->syncPartitions($templateId, $templateDto->partitions ?? [], $existingPartitionIds);

            return [
                'isNew' => false,
            ];
        }); // return DB transaction
    } // save()

    /**
     * 파티션 목록을 요청 본문과 동기화.
     *
     * - 배열 순서대로 sort_order 0..n
     * - partitionId가 기존 템플릿의 PK와 일치: UPDATE
     * - 일치하지 않거나 기존 목록에 없음: INSERT
     * - 기존 PK 중 요청에 없음: DELETE
     *
     * @param list<PartitionDto|mixed> $partitions
     * @param list<int> $existingPartitionIds
     */
    private function syncPartitions(int $templateId,
                                    array $partitions,
                                    array $existingPartitionIds): void
    {
        $requestIds = [];
        foreach (array_values($partitions) as $index => $partition) {
            if (!$partition instanceof PartitionDto) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Invalid partition payload at index %d: expected %s, got %s',
                        $index,
                        PartitionDto::class,
                        is_object($partition) ? $partition::class : gettype($partition)
                    )
                );
            }

            $partitionId = $partition->partitionId !== null && $partition->partitionId !== ''
                ? (int) $partition->partitionId
                : null;

            $partitionRow = $this->mapper->partitionToDbRow($partition, $templateId, $index);

            // UPDATE
            if ($partitionId !== null && in_array($partitionId, $existingPartitionIds, true)) {
                TemplatePartition::where('id', $partitionId)
                    ->where('template_id', $templateId)
                    ->update(array_merge($partitionRow, ['updated_at' => now()]));

                $requestIds[] = $partitionId;
            // INSERT
            } else {
                $newPartitionRow = new TemplatePartition();
                $newPartitionRow->fill($partitionRow);
                $newPartitionRow->template_id = $templateId;
                $newPartitionRow->save();
                $requestIds[] = (int) $newPartitionRow->id;
            }
        } // foreach

        $toDelete = array_diff($existingPartitionIds, $requestIds);
        if ($toDelete !== []) {
            TemplatePartition::where('template_id', $templateId)
                ->whereIn('id', $toDelete)
                ->delete();
        }
    } // syncPartitions()

} // TemplateRepository