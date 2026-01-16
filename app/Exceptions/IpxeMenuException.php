<?php

namespace App\Exceptions;

use Exception;

/**
 * iPXE 메뉴 관련 기본 예외 클래스
 */
class IpxeMenuException extends Exception
{
    protected $statusCode = 500;

    public function __construct($message = 'iPXE menu operation failed', $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * HTTP 상태 코드 반환
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

