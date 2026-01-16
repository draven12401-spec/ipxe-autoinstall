<?php

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;

class GetTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // GET 요청은 현재 파라미터가 없지만, 향후 필터링/페이지네이션을 위해 확장 가능
        return [
            // 예시: 향후 추가 가능한 필터링 파라미터
            // 'tag' => ['nullable', 'string', 'in:db,web,app'],
            // 'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}

