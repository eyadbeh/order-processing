<?php

namespace App\Commands;

use App\Contracts\CommandInterface;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApplyDiscountCommand implements CommandInterface
{
    private ?float $previousDiscount = null;
    private ?string $previousCode = null;

    public function __construct(
        private int $orderId,
        private int $userId,
        private string $code
    ) {}


    public function execute(): mixed
    {
        return DB::transaction(function () {

            $order = Order::query()
                ->where('user_id', $this->userId)
                ->lockForUpdate()
                ->findOrFail($this->orderId);

            if ($order->status !== 'placed') {
                throw new RuntimeException('Cannot discount this order.');
            }

            if ($order->discount_code !== null) {
                throw new RuntimeException('Discount already applied.');
            }

            if (strtoupper($this->code) !== 'SAVE10') {
                throw new RuntimeException('Invalid coupon.');
            }

            $this->previousDiscount = (float)$order->discount_amount;

            $this->previousCode = $order->discount_code;

            $discount = round((float)$order->subtotal * 0.10, 2);

            $order->update([
                'discount_code' => 'SAVE10',
                'discount_amount' => $discount,
                'total' => max(0, (float)$order->subtotal - $discount),
            ]);

            return $order;
        });
    }

    public function undo(): void
    {
        DB::transaction(function () {

            $order = Order::query()
                ->where('user_id', $this->userId)
                ->lockForUpdate()
                ->findOrFail($this->orderId);

            if ($order->discount_code !== strtoupper($this->code)) {
                throw new RuntimeException('Discount state has changed.');
            }

            $order->update([
                'discount_code' => $this->previousCode,
                'discount_amount' => $this->previousDiscount ?? 0,
                'total' => (float) $order->subtotal
                    - ($this->previousDiscount ?? 0),
            ]);
        });
    }

    public function historyPayload(): array
    {
        return [
            'order_id' => $this->orderId,
            'user_id' => $this->userId,
            'code' => strtoupper($this->code),
            'previous_discount' => $this->previousDiscount ?? 0,
            'previous_code' => $this->previousCode,
        ];
    }

    public function setPreviousState(
        float $discount,
        ?string $code
    ): void {
        $this->previousDiscount = $discount;
        $this->previousCode = $code;
    }
}