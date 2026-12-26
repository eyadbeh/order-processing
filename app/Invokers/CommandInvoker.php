<?php

namespace App\Invokers;

use App\Contracts\CommandInterface;
use App\Models\CommandHistory;
use App\Models\CommandLog;
use App\Commands\PlaceOrderCommand;
use App\Commands\CancelOrderCommand;
use App\Commands\ApplyDiscountCommand;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CommandInvoker
{
    public function execute(
        CommandInterface $command,
        string $type,
        int $userId,
        string $action
    ): mixed {

        return DB::transaction(function () use (
            $command,
            $type,
            $userId,
            $action
        ) {

            $result = $command->execute();

            $payload = $command->historyPayload();

            $history = CommandHistory::create([
                'user_id' => $userId,
                'command_type' => $type,
                'payload' => $payload,
                'status' => 'executed',
                'result_reference' => $result->id,
            ]);

            CommandLog::create([
                'user_id' => $userId,
                'action' => $action,
                'command_type' => $type,
                'status' => 'executed',
                'message' => 'Command executed successfully.',
                'context' => $payload,
            ]);

            return $result;
        });
    }

    public function undoLast(int $userId): array
    {
        return DB::transaction(function () use ($userId) {

            $history = CommandHistory::query()
                ->where('user_id', $userId)
                ->where('status', 'executed')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$history) {
                throw new RuntimeException(
                    'No command available to undo.'
                );
            }

            $command = $this->rebuildCommand(
                $history->command_type,
                $history->payload
            );

            $command->undo();

            $history->update([
                'status' => 'undone',
            ]);

            CommandLog::create([
                'user_id' => $userId,
                'action' => 'undo',
                'command_type' => $history->command_type,
                'status' => 'undone',
                'message' => 'Command undone successfully.',
                'context' => $history->payload,
            ]);

            return [
                'history_id' => $history->id,
                'command_type' => $history->command_type,
                'status' => 'undone',
            ];
        });
    }

    private function rebuildCommand(
        string $type,
        array $payload
    ): CommandInterface {

        return match ($type) {

            'place_order' => tap(
                new PlaceOrderCommand(
                    $payload['user_id'],
                    $payload['product_id'],
                    $payload['quantity']
                ),
                fn ($command) => $command->setCreatedOrderId(
                    $payload['order_id']
                )
            ),

            'cancel_order' => tap(
                new CancelOrderCommand(
                    $payload['order_id'],
                    $payload['user_id']
                ),
                fn ($command) => $command->setPreviousStatus(
                    $payload['previous_status']
                )
            ),

            'apply_discount' => tap(
                new ApplyDiscountCommand(
                    $payload['order_id'],
                    $payload['user_id'],
                    $payload['code']
                ),
                fn ($command) => $command->setPreviousState(
                    $payload['previous_discount'],
                    $payload['previous_code']
                )
            ),

            default => throw new RuntimeException(
                'Unsupported command type.'
            ),
        };
    }
}