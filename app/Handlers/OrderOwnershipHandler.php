<?php

namespace App\Handlers;

use App\Models\Order;
use App\Exceptions\ValidationRejectedException;

class OrderOwnershipHandler extends AbstractHandler
{
    protected function validate(array $context): void
    {
        if (!in_array(
            $context['action'],
            ['cancel_order', 'apply_discount']
        )) {
            return;
        }

        $exists = Order::where('id', $context['order_id'])
            ->where('user_id', $context['user_id'])
            ->exists();

        if (!$exists) {
            throw new ValidationRejectedException(
                'OrderOwnershipHandler',
                'Order does not belong to this user.'
            );
        }
    }
}