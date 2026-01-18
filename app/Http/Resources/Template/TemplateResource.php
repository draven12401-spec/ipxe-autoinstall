<?php

namespace App\Http\Resources\Template;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Dto\TemplateDto;

class TemplateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    /**
     * Full 방식: 모든 필드를 명시적으로 포함 (null 포함)
     * rootPwd는 보안상 값 대신 존재 여부만 표시
     */
    public function toArray($request): array
    {
        /** @var TemplateDto $templateDto */
        $templateDto = $this->resource;

        return [
            'templateId' => $templateDto->templateId,
            'name' => $templateDto->name,
            'tag' => $templateDto->tag,
            'createdAt' => $templateDto->createdAt,
            'modifiedAt' => $templateDto->modifiedAt,
            'hostname' => $templateDto->hostname,
            'partitions' => $templateDto->partitions !== null
                ? array_map(fn($partition) => $partition->toArray(), $templateDto->partitions)
                : [],
            'packages' => $templateDto->packages?->toArray(),
            'network' => $templateDto->network?->toArray(),
            'hasRootPwd' => $templateDto->rootPwd !== null,  // 보안상 값 대신 존재 여부만
        ];
    }
}

