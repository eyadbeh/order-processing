<?php

namespace Tests\Feature;

use App\Models\CommandLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderCommandsTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
        $this->product = Product::create(['name' => 'Keyboard', 'price' => 100, 'stock' => 5]);
    }

    public function test_placing_an_order_takes_stock_and_records_the_command(): void
    {
        $this->placeOrder(['quantity' => 2])
            ->assertCreated()
            ->assertJsonPath('data.status', 'placed')
            ->assertJsonPath('data.total', '200.00');

        $this->assertSame(3, $this->product->fresh()->stock);
        $this->assertDatabaseHas('command_histories', ['command_type' => 'place_order', 'status' => 'executed']);
        $this->assertDatabaseHas('command_logs', ['action' => 'place_order', 'status' => 'executed']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function rejectedOrders(): array
    {
        return [
            'not enough stock' => [['quantity' => 6], 'StockHandler'],
            'payment not valid' => [['payment_valid' => false], 'PaymentHandler'],
            'high fraud risk' => [['risk_score' => 71], 'FraudHandler'],
        ];
    }

    #[DataProvider('rejectedOrders')]
    public function test_a_rejected_order_names_its_handler_and_changes_nothing(array $input, string $handler): void
    {
        $this->placeOrder($input)->assertUnprocessable()->assertJsonPath('handler', $handler);

        $this->assertSame(5, $this->product->fresh()->stock);
        $this->assertSame(0, Order::count());
        $this->assertDatabaseHas('command_logs', ['status' => 'rejected', 'handler' => $handler]);
    }

    public function test_a_missing_or_unknown_user_gets_401(): void
    {
        foreach ([0, 999] as $userId) {
            $this->placeOrder(userId: $userId)
                ->assertUnauthorized()
                ->assertJsonPath('handler', 'AuthenticationHandler');
        }

        $this->assertSame(2, CommandLog::where('handler', 'AuthenticationHandler')->whereNull('user_id')->count());
    }

    public function test_cancelling_returns_the_stock_and_undo_takes_it_again(): void
    {
        $orderId = $this->placeOrder(['quantity' => 2])->json('data.id');

        $this->asCustomer()->postJson("/api/orders/{$orderId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(5, $this->product->fresh()->stock);

        $this->undo()->assertOk()->assertJsonPath('data.command_type', 'cancel_order');
        $this->assertSame('placed', Order::find($orderId)->status);
        $this->assertSame(3, $this->product->fresh()->stock);
    }

    public function test_a_customer_cannot_cancel_another_customers_order(): void
    {
        $orderId = $this->placeOrder()->json('data.id');

        $this->asCustomer(User::factory()->create()->id)
            ->postJson("/api/orders/{$orderId}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('handler', 'OrderOwnershipHandler');

        $this->assertSame('placed', Order::find($orderId)->status);
    }

    public function test_a_discount_applies_once_and_can_be_undone(): void
    {
        $orderId = $this->placeOrder(['quantity' => 2])->json('data.id');
        $discount = fn () => $this->asCustomer()->postJson("/api/orders/{$orderId}/discount", ['code' => 'save10']);

        $discount()->assertOk()->assertJsonPath('data.total', '180.00');
        $discount()->assertUnprocessable()->assertJsonPath('message', 'Discount already applied.');

        $this->undo()->assertOk();
        $this->assertSame('200.00', Order::find($orderId)->total);
        $this->assertNull(Order::find($orderId)->discount_code);
    }

    public function test_undo_walks_back_from_the_latest_command(): void
    {
        $orderId = $this->placeOrder(['quantity' => 2])->json('data.id');
        $this->asCustomer()->postJson("/api/orders/{$orderId}/discount", ['code' => 'SAVE10'])->assertOk();

        $this->undo()->assertJsonPath('data.command_type', 'apply_discount');
        $this->undo()->assertJsonPath('data.command_type', 'place_order');
        $this->undo()->assertUnprocessable()->assertJsonPath('message', 'No command available to undo.');

        $this->assertNull(Order::find($orderId));
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function placeOrder(array $input = [], ?int $userId = null): TestResponse
    {
        return $this->asCustomer($userId)->postJson('/api/orders', $input + [
            'product_id' => $this->product->id,
            'quantity' => 1,
            'payment_valid' => true,
        ]);
    }

    private function undo(): TestResponse
    {
        return $this->asCustomer()->postJson('/api/commands/undo');
    }

    private function asCustomer(?int $userId = null): static
    {
        return $this->withHeader('X-Demo-User-ID', (string) ($userId ?? $this->customer->id));
    }
}
