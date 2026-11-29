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
        $rawDeviceId = $request->input('device_id');
        $commandType = (string) $request->input('command_type', '');
        $payload = $request->input('payload');

        if (($rawDeviceId === null || $rawDeviceId === '') || $commandType === '') {
            return response()->json(['success' => false, 'message' => 'device_id dan command_type diperlukan.', 'data' => null], 400);
        }

        // Broadcast ke semua device (atau semua device online)
        if ($rawDeviceId === 'all' || $rawDeviceId === 'all_online') {
            return $this->createBulk($rawDeviceId, $commandType, $payload);
        }

        $deviceId = (int) $rawDeviceId;
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'device_id tidak valid.', 'data' => null], 400);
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

        return response()->json(['success' => true, 'message' => 'Perintah berhasil dikirim ke device.', 'data' => ['command_id' => $command->id]]);
    }

    private function createBulk(string $scope, string $commandType, mixed $payload): JsonResponse
    {
        $userId = Auth::id();
        $normalizedPayload = ($payload !== null && $payload !== '') ? (string) $payload : null;

        if ($commandType === 'wake') {
            $relayDevice = Device::where('is_active', true)
                ->where('status', 'online')
                ->orderByDesc('last_seen_at')
                ->first();

            if (! $relayDevice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada PC Online di LAN untuk meneruskan paket Wake-on-LAN.',
                    'data' => null,
                ], 400);
            }

            $offlineTargets = Device::where('is_active', true)
                ->where('status', 'offline')
                ->whereNotNull('mac_address')
                ->where('mac_address', '!=', '')
                ->get(['id', 'mac_address']);

            if ($offlineTargets->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada device offline yang memiliki MAC Address.',
                    'data' => null,
                ], 400);
            }

            $now = now();
            $rows = $offlineTargets->map(fn ($d) => [
                'device_id' => $relayDevice->id,
                'user_id' => $userId,
                'command_type' => 'wake',
                'payload' => $d->mac_address,
                'status' => 'pending',
                'created_at' => $now,
            ])->all();

            Command::insert($rows);

            return response()->json([
                'success' => true,
                'message' => 'Perintah Wake-on-LAN dikirim untuk ' . count($rows) . " device offline melalui relay {$relayDevice->hostname}.",
                'data' => ['count' => count($rows)],
            ]);
        }

        $query = Device::where('is_active', true);
        if ($scope === 'all_online') {
            $query->where('status', 'online');
        }

        $deviceIds = $query->pluck('id');
        if ($deviceIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada device yang sesuai untuk dikirimi perintah.',
                'data' => null,
            ], 400);
        }

        $now = now();
        $rows = $deviceIds->map(fn ($id) => [
            'device_id' => $id,
            'user_id' => $userId,
            'command_type' => $commandType,
            'payload' => $normalizedPayload,
            'status' => 'pending',
            'created_at' => $now,
        ])->all();

        Command::insert($rows);

        return response()->json([
            'success' => true,
            'message' => 'Perintah berhasil dikirim ke ' . count($rows) . ' device.',
            'data' => ['count' => count($rows)],
        ]);
    }
}
