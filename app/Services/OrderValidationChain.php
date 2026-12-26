<?php

namespace App\Services;

use App\Handlers\AuthenticationHandler;
use App\Handlers\StockHandler;
use App\Handlers\PaymentHandler;
use App\Handlers\FraudHandler;
use App\Handlers\OrderOwnershipHandler;

class OrderValidationChain
{
    public function validate(array $context): void
    {
        $auth = new AuthenticationHandler();

        $stock = new StockHandler();

        $payment = new PaymentHandler();

        $fraud = new FraudHandler();

        $ownership = new OrderOwnershipHandler();

        $auth
            ->setNext($stock)
            ->setNext($payment)
            ->setNext($fraud)
            ->setNext($ownership);

        $auth->handle($context);
    }
}