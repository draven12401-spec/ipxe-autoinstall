<?php

namespace App\Http\Resources\Template;

use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TemplateCollection extends ResourceCollection
{
    /**
     * 각 항목을 TemplateResource로 변환
     */
    public $collects = TemplateResource::class;

    public function __construct($resource, 
                    private readonly ?LengthAwarePaginator $paginator = null)
    {
        parent::__construct($resource);
    }

    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        return new self($paginator->items(), $paginator);
    }
    

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        if ($this->paginator === null) {
            return [
                'data' => $this->collection,
                'meta' => [
                    'count' => $this->collection->count(),
                ],
            ];
        }

        $page = $this->paginator;

        return [
            'data' => $this->collection,
            'links' => [
                'first' => $page->url(1),
                'last' => $page->url($page->lastPage()),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'count' => $this->collection->count(),
            ],
        ];
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function with($request): array
    {
        return [
            'success' => true,
        ];
    }
}

