<?php

namespace App\Handlers;

use App\Models\User;
use App\Exceptions\ValidationRejectedException;

class AuthenticationHandler extends AbstractHandler
{
    protected function validate(array $context): void
    {
        $userId = $context['user_id'] ?? null;

        if (!$userId || !User::whereKey($userId)->exists()) 
        {
            throw new ValidationRejectedException(
                'AuthenticationHandler',
                'User is not authenticated.'
            );
        }
    }
}