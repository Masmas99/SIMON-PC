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

        $targetDevice = Device::where('id', $deviceId)->where('is_active', true)->first();
        if (! $targetDevice) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        if ($commandType === 'wake') {
            $mac = trim((string) ($payload ?: $targetDevice->mac_address ?: ''));
            if ($mac === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'MAC Address device target belum tercatat. Pastikan device pernah terhubung sekali atau isi MAC Address di kolom Payload.',
                    'data' => null,
                ], 400);
            }

            $relayDevice = Device::where('is_active', true)
                ->where('status', 'online')
                ->where('id', '!=', $targetDevice->id)
                ->orderByDesc('last_seen_at')
                ->first();

            if (! $relayDevice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada PC lain yang sedang Online di LAN untuk meneruskan paket Wake-on-LAN.',
                    'data' => null,
                ], 400);
            }

            $command = Command::create([
                'device_id' => $relayDevice->id,
                'user_id' => Auth::id(),
                'command_type' => 'wake',
                'payload' => $mac,
                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => "Perintah Wake-on-LAN ({$mac}) diteruskan melalui relay {$relayDevice->hostname}.",
                'data' => [
                    'command_id' => $command->id,
                    'relay_device' => $relayDevice->hostname,
                    'target_mac' => $mac,
                ],
            ]);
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
