<?php

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;

class DeleteTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '템플릿 이름은 필수입니다.',
            'name.max' => '템플릿 이름은 255자를 초과할 수 없습니다.',
        ];
    }

    /**
     * Query 파라미터로 받는 경우를 위해 prepareForValidation 오버라이드
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->query('name'),
        ]);
    }
}

