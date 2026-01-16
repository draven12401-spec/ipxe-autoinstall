<?php

namespace App\Http\Resources\Template;

use Illuminate\Http\Resources\Json\JsonResource;

class TemplateDeleteResponseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        /** @var array{name: string} $data */
        $data = $this->resource;

        return [
            'success' => true,
            'message' => 'Template deleted: ' . $data['name'],
            'deleted' => $data['name'],
        ];
    }
}

