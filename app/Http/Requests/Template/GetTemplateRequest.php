<?php

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;

class GetTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $config = config('templates.pagination', []);
        $default = (int) ($config['default_per_page'] ?? 5);
        $min = (int) ($config['min_per_page'] ?? 1);
        $max = (int) ($config['max_per_page'] ?? 50);

        $page = max(1, (int) $this->integer('page', 1));
        $perPage = (int) $this->integer('per_page', $default);
        $perPage = max($min, min($max, $perPage));

        $this->merge([
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function rules(): array
    {
        // GET 요청은 현재 파라미터가 없지만, 향후 필터링/페이지네이션을 위해 확장 가능
        return [
            // 예시: 향후 추가 가능한 필터링 파라미터
            // 'tag' => ['nullable', 'string', 'in:db,web,app'],
            // 'search' => ['nullable', 'string', 'max:255'],

            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:50'],
        ];
    }
}

