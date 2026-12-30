<?php

namespace App\Exceptions\Auth;

use RuntimeException;

class InvalidSessionVersionException extends RuntimeException
{
    public function __construct(string $message = 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.')
    {
        parent::__construct($message);
    }
}
