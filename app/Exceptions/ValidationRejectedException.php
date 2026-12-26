<?php

namespace App\Exceptions;

use RuntimeException;

class ValidationRejectedException extends RuntimeException
{
    public function __construct(
        public readonly string $handler,
        string $message
    ) {
        parent::__construct($message);
    }
}