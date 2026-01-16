<?php

namespace App\Exceptions;

/**
 * Rocky Linux 버전을 찾을 수 없을 때 발생하는 예외
 */
class RockyVersionNotFoundException extends IpxeMenuException
{
    protected $statusCode = 500; // Internal Server Error

    public function __construct($htmlDir = null, $code = 0, \Exception $previous = null)
    {
        $message = 'No Rocky Linux versions found (rocky9_*)';
        if ($htmlDir) {
            $message .= " in directory: {$htmlDir}";
        }
        
        parent::__construct($message, $code, $previous);
    }
}

