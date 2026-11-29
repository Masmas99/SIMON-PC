<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Models\Command;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommandAjaxController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        return match ((string) $request->query('action', '')) {
            'list' => $this->list(),
            'create' => $this->create($request),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    private function list(): JsonResponse
    {
        $rows = DB::table('commands as c')
            ->join('devices as d', 'd.id', '=', 'c.device_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->select(
                'c.id', 'c.command_type', 'c.status', 'c.payload',
                'c.result_message', 'c.created_at', 'c.sent_at', 'c.executed_at',
                'd.hostname', 'u.full_name as user_name'
            )
            ->orderByDesc('c.created_at')
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function create(Request $request): JsonResponse
    {
        $deviceId = (int) $request->input('device_id', 0);
        $commandType = (string) $request->input('command_type', '');
        $payload = $request->input('payload');

        if ($deviceId <= 0 || $commandType === '') {
            return response()->json(['success' => false, 'message' => 'device_id dan command_type diperlukan.', 'data' => null], 400);
        }

        if (! Device::where('id', $deviceId)->where('is_active', true)->exists()) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        $command = Command::create([
            'device_id' => $deviceId,
            'user_id' => Auth::id(),
            'command_type' => $commandType,
            'payload' => $payload !== '' ? $payload : null,
            'status' => 'pending',
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['command_id' => $command->id]]);
    }
}
