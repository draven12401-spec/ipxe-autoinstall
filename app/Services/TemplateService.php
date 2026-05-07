<?php

namespace App\Services;


use DateTimeImmutable;
use DateTimeInterface;
use App\Dto\TemplateDto;
use App\Repositories\TemplateRepository;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;


/**
 * 템플릿 비즈니스 로직 서비스
 * 
 * 템플릿의 생성, 조회, 수정, 삭제 로직을 처리합니다.
 */
class TemplateService
{
    /**
     * @param TemplateRepository $repository DB 기반 템플릿 저장소
     */
    public function __construct(
        private TemplateRepository $repository
    ) {}

    /* 
    * 페이지네이션 처리
    * @param int $perPage
    * @param int $page
    * @return LengthAwarePaginator
    */
    public function findPage(int $page, int $perPage): LengthAwarePaginator
    {
        try {
            return $this->repository->paginate($perPage, $page);
        } catch (\Throwable $e) {
            Log::error('Failed to get templates page: ' . $e->getMessage());
            throw new TemplateStorageException(
                'Failed to get templates page: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * 저장된 모든 템플릿을 조회
     *
     * @return list<TemplateDto>
     * @throws TemplateStorageException 조회에 실패한 경우
     */
    public function findAll(): array
    {
        try {
            return $this->repository->findAll();
        } catch (\Throwable $e) {
            Log::error('Failed to get templates: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to get templates: ' . $e->getMessage(), 0, $e);
        }
    } // findAll()

    /**
     * PK(templateId)로 템플릿을 조회.
     *
     * @param string $templateId
     * @return TemplateDto
     * @throws TemplateNotFoundException 해당 ID의 템플릿이 없을 때
     */
    public function findById(string $templateId): TemplateDto {
        $template = $this->repository->findById($templateId);

        if ($template === null) {
            throw TemplateNotFoundException::byId($templateId);
        }

        return $template;
    } // findById()

    /**
     * 이름으로 템플릿을 조회.
     *
     * @param string $name
     * @return TemplateDto|null 존재하지 않으면 null
     */
    public function findByName(string $name): ?TemplateDto {
        return $this->repository->findByName($name);
    }

    /**
     * 이름으로 템플릿을 찾은 뒤 PK 기준으로 삭제.
     *
     * @param string $name
     * @throws TemplateNotFoundException 해당 이름의 템플릿이 없을 때
     * @throws TemplateStorageException 삭제에 실패한 경우
     */
    public function delete(string $name): void
    {
        $template = $this->repository->findByName($name);
        if ($template === null || 
            $template->templateId === null || 
            $template->templateId === '') {
            throw TemplateNotFoundException::byName($name);
        }

        $isDeleted = $this->repository->delete($template->templateId);

        if (!$isDeleted) {
            throw new TemplateStorageException('Failed to delete template: ' . $name);
        }

        Log::info('Deleted template: ' . $name . '(id ' . $template->templateId . ')');
    }

    /**
     * 이름으로 템플릿 존재 여부를 반환.
     *
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool {
        return $this->repository->exists($name);
    }


    /**
     * 템플릿을 저장. (신규 생성 또는 수정)
     *
     * @param TemplateDto $templateDto
     * @param DateTimeInterface|null $lastKnownUpdatedAt 수정 시 낙관적 잠금에 사용할 기준 시각(생성 시 null)
     * @return array{isNew: bool, template: TemplateDto}
     * @throws TemplateStorageException 저장 또는 재조회에 실패한 경우
     */
    public function save(TemplateDto $templateDto, 
                        ?DateTimeInterface $lastKnownUpdatedAt = null): array {
        try {
            $result = $this->repository->save($templateDto, $lastKnownUpdatedAt);

            // 요청 본문(저장에 사용한 DTO) vs 저장 후 DB에서 PK로 재조회한 DTO
            $originalTemplate = $templateDto;
            $savedTemplate = null;
            // Update
            if ($templateDto->templateId !== null && $templateDto->templateId !== '') {
                $savedTemplate = $this->repository->findById($templateDto->templateId);
            // Create
            } elseif (isset($result['isNew']) && $result['isNew'] === true) {
                $savedTemplate = $this->repository->findByName($templateDto->name);
            }

            $template = $savedTemplate ?? $originalTemplate;

            Log::info(($result['isNew'] ? 'Created' : 'Updated') . ' template: ' . $template->name);

            return [
                'isNew' => (bool) $result['isNew'],
                'template' => $template,
            ];

        } catch (\RuntimeException $e) {
            // Optimistic Lock / Not found
            throw new TemplateStorageException($e->getMessage(), 0, $e);
        } catch (\Throwable $e) {
            Log::error('Failed to save template: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to save template: ' . $e->getMessage(), 0, $e);
        } // try-catch
    } // save()

    /**
     * 헬퍼 메소드 : Optimistic Lock - 타임스탬프 문자열을 파싱.
     *
     * @param string|null $value
     * @return DateTimeInterface|null 빈 문자열·null이면 null
     * @throws TemplateStorageException 파싱할 수 없는 형식인 경우
     */
    public function parseLastKnownUpdateAt(?string $value): ?DateTimeInterface {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable) {
            throw new TemplateStorageException('Invalid lastKnownUpdatedAt format : ' . $value);
        }
    } // parseLastKnownUpdateAt()

} // TemplateService