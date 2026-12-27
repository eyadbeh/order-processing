<?php

namespace App\Services;

use App\Contracts\CommandInterface;
use App\Exceptions\ValidationRejectedException;
use App\Invokers\CommandInvoker;
use App\Models\CommandLog;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderProcessor
{
    public function __construct(
        private OrderValidationChain $chain,
        private CommandInvoker $invoker
    ) {}

    public function process(
        array $context,
        CommandInterface $command,
        string $commandType,
        int $userId
    ): mixed {

        try {

            $this->chain->validate($context);

            return $this->invoker->execute(
                $command,
                $commandType,
                $userId,
                $context['action']
            );

        } catch (Throwable $exception) {

            $handler = $exception instanceof ValidationRejectedException
                ? $exception->handler
                : null;

            CommandLog::create([
                // An unknown user id would break the foreign key and hide the real rejection
                'user_id' => $handler === 'AuthenticationHandler' ? null : $userId,
                'action' => $context['action'],
                'command_type' => $commandType,
                'status' => 'rejected',
                'handler' => $handler,
                'message' => $exception->getMessage(),
                'context' => $context,
            ]);

            Log::warning('Order request rejected', [
                'handler' => $handler,
                'reason' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}