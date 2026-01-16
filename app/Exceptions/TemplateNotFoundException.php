<?php

namespace App\Exceptions;

/**
 * 템플릿을 찾을 수 없을 때 발생하는 예외
 */
class TemplateNotFoundException extends TemplateException
{
    protected $statusCode = 404; // Not Found

    public function __construct($templateName = null, $code = 0, \Exception $previous = null)
    {
        $message = $templateName 
            ? "Template '{$templateName}' not found"
            : 'Template not found';
        
        parent::__construct($message, $code, $previous);
    }
}

