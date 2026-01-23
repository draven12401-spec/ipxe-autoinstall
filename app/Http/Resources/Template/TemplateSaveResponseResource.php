<?php

namespace App\Http\Resources\Template;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Dto\TemplateDto;

class TemplateSaveResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        /** @var array{template: TemplateDto} $data */
        $data = $this->resource;

        return [
            'success' => true,
            'message' => 'Template created successfully',
            'template' => new TemplateResource($data['template']),
        ];
    }
}

