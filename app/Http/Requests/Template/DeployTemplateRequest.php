<?php

namespace App\Http\Requests\Template;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class DeployTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // deploy는 raw text body를 받으므로 기본 검증만 수행
        return [
            // body는 getContent()로 직접 접근하므로 여기서는 최소한의 검증만
        ];
    }

    /**
     * Raw text body가 비어있지 않은지 검증
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $content = $this->getContent();
            if (empty($content)) {
                $validator->errors()->add('body', 'Request body is required and cannot be empty.');
            }
        });
    }

    /**
     * 검증 실패 시 plain text로 응답 (initrd 환경 호환)
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->all();
        $errorMessage = "Error: " . implode(', ', $errors) . "\n";

        throw new HttpResponseException(
            response($errorMessage, 400)
                ->header('Content-Type', 'text/plain; charset=utf-8')
        );
    }
}

