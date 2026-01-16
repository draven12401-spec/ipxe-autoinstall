<?php

namespace App\Exceptions;

/**
 * 템플릿 목록이 비어있을 때 발생하는 예외
 */
class TemplatesEmptyException extends IpxeMenuException
{
    protected $statusCode = 500; // Internal Server Error

    public function __construct($templatesDir = null, $code = 0, \Exception $previous = null)
    {
        $message = 'No templates found';
        if ($templatesDir) {
            $message .= " in directory: {$templatesDir}";
        }
        
        parent::__construct($message, $code, $previous);
    }
}

