<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Order;
use App\Models\Product;
use App\Commands\PlaceOrderCommand;
use App\Commands\CancelOrderCommand;
use App\Commands\ApplyDiscountCommand;
use App\Services\OrderProcessor;
use App\Exceptions\ValidationRejectedException;
use Throwable;

class OrderController extends Controller
{
    public function store(
        Request $request,
        OrderProcessor $processor
    ): JsonResponse {

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'payment_valid' => 'required|boolean',
            'risk_score' => 'nullable|integer|min:0|max:100',
        ]);

        $userId = (int) $request->header('X-Demo-User-ID');

        $context = [
            'action' => 'place_order',
            'user_id' => $userId,
            'product_id' => $data['product_id'],
            'quantity' => $data['quantity'],
            'payment_valid' => $data['payment_valid'],
            'risk_score' => $data['risk_score'] ?? 0,
        ];

        $command = new PlaceOrderCommand(
            $userId,
            $data['product_id'],
            $data['quantity']
        );

        try {

            $order = $processor->process(
                $context,
                $command,
                'place_order',
                $userId
            );

            return response()->json([
                'message' => 'Order placed successfully.',
                'data' => $order,
            ], 201);

        } catch (Throwable $exception) {

            return $this->errorResponse($exception);
        }
    }

    public function cancel(
        Request $request,
        int $orderId,
        OrderProcessor $processor
    ): JsonResponse {

        $userId = (int) $request->header('X-Demo-User-ID');

        $context = [
            'action' => 'cancel_order',
            'user_id' => $userId,
            'order_id' => $orderId,
        ];

        $command = new CancelOrderCommand(
            $orderId,
            $userId
        );

        try {

            $order = $processor->process(
                $context,
                $command,
                'cancel_order',
                $userId
            );

            return response()->json([
                'message' => 'Order cancelled.',
                'data' => $order,
            ]);

        } catch (Throwable $exception) {

            return $this->errorResponse($exception);
        }
    }

    public function discount(
        Request $request,
        int $orderId,
        OrderProcessor $processor
    ): JsonResponse {

        $data = $request->validate([
            'code' => 'required|string|max:30',
        ]);

        $userId = (int) $request->header('X-Demo-User-ID');

        $context = [
            'action' => 'apply_discount',
            'user_id' => $userId,
            'order_id' => $orderId,
        ];

        $command = new ApplyDiscountCommand(
            $orderId,
            $userId,
            $data['code']
        );

        try {

            $order = $processor->process(
                $context,
                $command,
                'apply_discount',
                $userId
            );

            return response()->json([
                'message' => 'Discount applied.',
                'data' => $order,
            ]);

        } catch (Throwable $exception) {

            return $this->errorResponse($exception);
        }
    }

    public function show(
        Request $request,
        int $orderId
    ): JsonResponse {

        $userId = (int) $request->header('X-Demo-User-ID');

        $order = Order::where('user_id', $userId)
            ->with('product')
            ->findOrFail($orderId);

        return response()->json([
            'data' => $order,
        ]);
    }

    private function errorResponse(
        Throwable $exception
    ): JsonResponse {

        $status = $exception instanceof ValidationRejectedException
            && $exception->handler === 'AuthenticationHandler'
                ? 401
                : 422;

        return response()->json([
            'message' => $exception->getMessage(),
            'handler' => $exception instanceof ValidationRejectedException
                ? $exception->handler
                : null,
        ], $status);
    }
}