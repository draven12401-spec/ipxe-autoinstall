<?php

namespace App\Exceptions;

/**
 * 템플릿 저장소 관련 오류 발생 시 예외
 */
class TemplateStorageException extends TemplateException
{
    protected $statusCode = 500; // Internal Server Error

    public function __construct($message = 'Failed to access template storage', $code = 0, \Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

