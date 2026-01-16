<?php

namespace App\Http\Resources\Template;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Dto\Template\TemplateDto;

class TemplateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        /** @var TemplateDto $templateDto */
        $templateDto = $this->resource;

        $result = [
            'templateId' => $templateDto->templateId,
            'name' => $templateDto->name,
            'tag' => $templateDto->tag,
        ];

        if ($templateDto->createdAt !== null) {
            $result['createdAt'] = $templateDto->createdAt;
        }

        if ($templateDto->modifiedAt !== null) {
            $result['modifiedAt'] = $templateDto->modifiedAt;
        }

        if ($templateDto->hostname !== null) {
            $result['hostname'] = $templateDto->hostname;
        }

        if ($templateDto->partitions !== null) {
            $result['partitions'] = array_map(
                fn($partition) => $partition->toArray(),
                $templateDto->partitions
            );
        }

        if ($templateDto->packages !== null) {
            $result['packages'] = $templateDto->packages->toArray();
        }

        if ($templateDto->network !== null) {
            $result['network'] = $templateDto->network->toArray();
        }

        // rootPwd는 보안상 제외 (필요시 주석 해제)
        // if ($templateDto->rootPwd !== null) {
        //     $result['rootPwd'] = $templateDto->rootPwd;
        // }

        return $result;
    }
}

