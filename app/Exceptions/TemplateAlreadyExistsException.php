<?php

namespace App\Exceptions;

/**
 * 템플릿이 이미 존재할 때 발생하는 예외
 */
class TemplateAlreadyExistsException extends TemplateException
{
    protected $statusCode = 409; // Conflict

    public function __construct($templateName = null, $code = 0, \Exception $previous = null)
    {
        $message = $templateName 
            ? "Template '{$templateName}' already exists"
            : 'Template already exists';
        
        parent::__construct($message, $code, $previous);
    }
}

