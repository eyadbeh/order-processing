<?php

namespace App\Handlers;

use App\Exceptions\ValidationRejectedException;

class FraudHandler extends AbstractHandler
{
    protected function validate(array $context): void
    {
        $riskScore = $context['risk_score'] ?? 0;

        if ($riskScore > 70) {
            throw new ValidationRejectedException(
                'FraudHandler',
                'Order rejected due to high risk.'
            );
        }
    }
}