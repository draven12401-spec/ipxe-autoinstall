<?php

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\TemplateDto;

class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Server managed fields - URL에서 가져옴
            'templateId' => ['prohibited'],
            'createdAt' => ['prohibited'],

            // 클라이언트 입력 필드
            'modifiedAt' => ['required', 'date'], // Optimistic Lock: GET 응답의 modifiedAt과 동일해야 함
            'name' => ['required', 'string', 'max:255'],
            'tag' => ['required', 'string', 'in:db,web,app'],
            'hostname' => ['nullable', 'string', 'max:255'],
            'rootPwd' => ['nullable', 'string'],

            // partitions 배열
            'partitions' => ['nullable', 'array'],
            'partitions.*.partitionId' => ['nullable', 'string'], // 수정 시 기존 ID 유지
            'partitions.*.onDisk' => ['required', 'string', 'in:__OS_DISK__,__DATA_DISK__'],
            'partitions.*.mountPoint' => ['required', 'string'],
            'partitions.*.size' => ['required', 'integer', 'min:0'],
            'partitions.*.isGrow' => ['required', 'boolean'],
            'partitions.*.fileSystem' => ['required', 'string', 'in:xfs,ext4,swap'],
            'partitions.*.vgName' => ['nullable', 'string'],
            'partitions.*.lvName' => ['nullable', 'string'],

            // packages (추후 구현 예정)
            'packages' => ['nullable', 'array'],

            // network (추후 구현 예정)
            'network' => ['nullable', 'array'],

            // templateId·createdAt는 URL/서버 전용 (templateId는 toDto에서 주입)
        ];
    }

    public function messages(): array
    {
        return [
            'modifiedAt.required' => '수정 시 마지막으로 조회한 수정 시각(modifiedAt)이 필요합니다.',
            'modifiedAt.date' => 'modifiedAt은 유효한 날짜 형식이어야 합니다.',
            'name.required' => '템플릿 이름은 필수입니다.',
            'name.max' => '템플릿 이름은 255자를 초과할 수 없습니다.',
            'tag.required' => '태그는 필수입니다.',
            'tag.in' => '태그는 db, web, app 중 하나여야 합니다.',
            'hostname.max' => '호스트명은 255자를 초과할 수 없습니다.',
            'partitions.*.onDisk.required' => '디스크 타입은 필수입니다.',
            'partitions.*.onDisk.in' => '디스크 타입은 __OS_DISK__ 또는 __DATA_DISK__여야 합니다.',
            'partitions.*.mountPoint.required' => '마운트 포인트는 필수입니다.',
            'partitions.*.size.required' => '크기는 필수입니다.',
            'partitions.*.size.integer' => '크기는 정수여야 합니다.',
            'partitions.*.size.min' => '크기는 0 이상이어야 합니다.',
            'partitions.*.isGrow.required' => '자동 확장 여부는 필수입니다.',
            'partitions.*.isGrow.boolean' => '자동 확장 여부는 true 또는 false여야 합니다.',
            'partitions.*.fileSystem.required' => '파일시스템은 필수입니다.',
            'partitions.*.fileSystem.in' => '파일시스템은 xfs, ext4, swap 중 하나여야 합니다.',
        ];
    }

    /**
     * 검증된 데이터를 Domain DTO로 변환
     * URL의 templateId를 DTO에 포함시킴
     */
    public function toDto(string $templateId): TemplateDto
    {
        $validated = $this->validated();
        $validated['templateId'] = $templateId;
        
        return TemplateDto::fromArray($validated);
    }
}

