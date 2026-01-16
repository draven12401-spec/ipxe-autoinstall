<?php

namespace App\Http\Resources\Template;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Dto\Template\TemplateDto;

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
        /** @var array{isNew: bool, template: TemplateDto} $data */
        $data = $this->resource;

        return [
            'success' => true,
            'message' => $data['isNew'] 
                ? 'Template created successfully' 
                : 'Template updated successfully',
            'template' => new TemplateResource($data['template']),
            'isNew' => $data['isNew'],
        ];
    }
}

