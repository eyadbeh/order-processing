<?php

namespace App\Handlers;

use App\Exceptions\ValidationRejectedException;

class PaymentHandler extends AbstractHandler
{
    protected function validate(array $context): void
    {
        if ($context['action'] !== 'place_order') {
            return;
        }

        if (($context['payment_valid'] ?? false) !== true) {
            throw new ValidationRejectedException(
                'PaymentHandler',
                'Payment validation failed.'
            );
        }
    }
}