<?php

namespace App\Exceptions;

/**
 * 템플릿을 찾을 수 없을 때 발생하는 예외
 * 
 * Named Constructor 패턴을 사용하여 ID/Name으로 구분
 */
class TemplateNotFoundException extends TemplateException
{
    protected $statusCode = 404; // Not Found

    public function __construct(string $message, $code = 0, \Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * templateId로 템플릿을 찾을 수 없을 때
     */
    public static function byId(string $templateId): self
    {
        return new self("Template with ID '{$templateId}' not found");
    }

    /**
     * templateName으로 템플릿을 찾을 수 없을 때
     */
    public static function byName(string $templateName): self
    {
        return new self("Template with name '{$templateName}' not found");
    }
}

