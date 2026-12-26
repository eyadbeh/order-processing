<?php

namespace App\Handlers;

use App\Models\Product;
use App\Exceptions\ValidationRejectedException;

class StockHandler extends AbstractHandler
{
    protected function validate(array $context): void
    {
        if ($context['action'] !== 'place_order') {
            return;
        }

        $product = Product::find($context['product_id']);

        if (!$product || $product->stock < $context['quantity']) {
            throw new ValidationRejectedException(
                'StockHandler',
                'Insufficient stock.'
            );
        }
    }
}