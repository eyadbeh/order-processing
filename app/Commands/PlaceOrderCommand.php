<?php

namespace App\Commands;

use App\Contracts\CommandInterface; 
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlaceOrderCommand implements CommandInterface
{
    private ?int $createdOrderId = null;

    public function __construct(
        private int $userId,
        private int $productId,
        private int $quantity
    ){}

    public function execute(): mixed
    {
        return DB::transaction(function () {

            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($this->productId);

            if($product->stock < $this->quantity)
                {
                    throw new RunTimeException('Insufficient stock for order.');
                }

            $subtotal = $product->price * $this->quantity;

            $product->decrement('stock', $this->quantity);

            $order = Order::create([
                'user_id' => $this->userId,
                'product_id' => $this->productId,
                'quantity' => $this->quantity,
                'subtotal' => $subtotal,
                'discount_code' => null,
                'discount_amount' => 0,
                'total' => $subtotal,
                'status' => 'placed',
            ]);

            $this->createdOrderId = $order->id;
            
            return $order;

        });
    }

    public function undo(): void
    {
        if (!$this->createdOrderId) {
            throw new RuntimeException('No order to undo.');
        }

        DB::transaction(function () {

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($this->createdOrderId);

            if ($order->status !== 'placed' || $order->discount_code !== null)
            {
                throw new RuntimeException('Order cannot be undone in its current state.');
            }

            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($order->product_id);

            $product->increment('stock', $order->quantity);

            $order->delete();

        });
    }

    public function histroyPayload(): array
    {
        return [
            'user_id' => $this->userId,
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
            'order_id' => $this->createdOrderId,
        ];
    }

    public function setCreatedOrderId(int $id): void
    {
        $this->createdOrderId = $id;
    }
}