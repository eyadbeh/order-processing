<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Invokers\CommandInvoker;
use App\Models\CommandLog;
use Throwable;

class CommandController extends Controller
{
    public function undo(
        Request $request,
        CommandInvoker $invoker
    ): JsonResponse {

        $userId = (int) $request->header('X-Demo-User-ID');

        try {

            $result = $invoker->undoLast($userId);

            return response()->json([
                'message' => 'Command undone successfully.',
                'data' => $result,
            ]);

        } catch (Throwable $exception) {

            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function logs(Request $request): JsonResponse
    {
        $userId = (int) $request->header('X-Demo-User-ID');

        return response()->json([
            'data' => CommandLog::where('user_id', $userId)
                ->latest()
                ->limit(100)
                ->get(),
        ]);
    }
}