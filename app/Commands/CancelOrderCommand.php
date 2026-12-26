<?php

namespace App\Commands;

use App\Contracts\CommandInterface;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CancelOrderCommand implements CommandInterface
{
    private ?string $previousStatus = null;

    public function __construct(
        private int $orderId,
        private int $userId
    ) {}

    public function execute(): mixed
    {
        return DB::transaction(function () {

            $order = Order::query()
                ->where('user_id', $this->userId)
                ->lockForUpdate()
                ->findOrFail($this->orderId);

            if ($order->status !== 'placed') {
                throw new RuntimeException('Only placed orders can be cancelled.');
            }

            $this->previousStatus = $order->status;

            $order->update(['status' => 'cancelled']);

            $order->product()->increment('stock', $order->quantity);

            return $order;
        });
    }

    public function undo(): void
    {
        if ($this->previousStatus !== 'placed') {
            throw new RuntimeException('Invalid previous state.');
        }

        DB::transaction(function () {

            $order = Order::query()
                ->where('user_id', $this->userId)
                ->lockForUpdate()
                ->findOrFail($this->orderId);

            if ($order->status !== 'cancelled') {
                throw new RuntimeException('Order is not cancelled.');
            }

            $product = $order->product()
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->stock < $order->quantity) {
                throw new RuntimeException('Insufficient stock to restore order.');
            }

            $product->decrement('stock', $order->quantity);

            $order->update(['status' => $this->previousStatus]);
        });
    }

    public function historyPayload(): array
    {
        return [
            'order_id' => $this->orderId,
            'user_id' => $this->userId,
            'previous_status' => $this->previousStatus,
        ];
    }

    public function setPreviousStatus(string $status): void
    {
        $this->previousStatus = $status;
    }
}