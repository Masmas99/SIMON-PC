<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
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
        if (! $request->user()?->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat mengelola perintah remote.', 'data' => null], 403);
        }

        return match ((string) $request->query('action', '')) {
            'list' => $this->list(),
            'create' => $this->create($request),
            'cancel' => $this->cancel($request),
            'cancel_all_pending' => $this->cancelAllPending($request),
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

        // For Wake-on-LAN commands routed through a relay PC, show the actual target device hostname
        $macToHostname = Device::whereNotNull('mac_address')
            ->where('mac_address', '!=', '')
            ->get(['hostname', 'mac_address'])
            ->mapWithKeys(fn ($dev) => [strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) $dev->mac_address)) => $dev->hostname])
            ->all();

        foreach ($rows as $row) {
            if ($row->command_type === 'wake' && ! empty($row->payload)) {
                $cleanMac = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) $row->payload));
                $targetHost = $macToHostname[$cleanMac] ?? null;
                if ($targetHost) {
                    $row->hostname = $targetHost;
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function create(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }

        $rawDeviceId = $request->input('device_id');
        $commandType = (string) $request->input('command_type', '');
        $payload = $request->input('payload');

        if (($rawDeviceId === null || $rawDeviceId === '') || $commandType === '') {
            return response()->json(['success' => false, 'message' => 'device_id dan command_type diperlukan.', 'data' => null], 400);
        }

        if ($commandType === 'wake' && ! config('simonpc.features.wake_on_lan')) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur Wake-on-LAN (Nyalakan PC) sedang dinonaktifkan.',
                'data' => null,
            ], 403);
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

            $relayDevice = $this->findWolRelayDevice($targetDevice);

            if (! $relayDevice) {
                // Jika tidak ada PC relay Online di subnet yang sama, kirim Magic Packet langsung dari server
                // (mendukung LAN lokal maupun Wake-on-WAN via Public IP + Port Forward UDP 9 di router sekolah)
                if ($this->sendDirectWolPacket($mac, $targetDevice->ip_address, $targetDevice->public_ip)) {
                    $command = Command::create([
                        'device_id' => $targetDevice->id,
                        'user_id' => Auth::id(),
                        'command_type' => 'wake',
                        'payload' => $mac,
                        'status' => 'executed',
                        'result_message' => "Magic Packet WoL ({$mac}) dikirim langsung dari server.",
                        'sent_at' => now(),
                        'executed_at' => now(),
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => "Perintah Nyalakan PC ({$targetDevice->hostname} / {$mac}) dikirim langsung dari server.",
                        'data' => [
                            'command_id' => $command->id,
                            'relay_device' => 'direct-server',
                            'target_mac' => $mac,
                        ],
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim paket Wake-on-LAN dari server.',
                    'data' => null,
                ], 500);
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

    private function cancel(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }

        $user = $request->user();
        if (! $user || ! $user->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.', 'data' => null], 403);
        }

        $commandId = (int) $request->input('command_id', 0);
        if ($commandId <= 0) {
            return response()->json(['success' => false, 'message' => 'command_id tidak valid.', 'data' => null], 400);
        }

        $command = Command::find($commandId);
        if (! $command) {
            return response()->json(['success' => false, 'message' => 'Perintah tidak ditemukan.', 'data' => null], 404);
        }

        if (! in_array($command->status, ['pending', 'sent'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Perintah dengan status '{$command->status}' tidak dapat dibatalkan.",
                'data' => null,
            ], 400);
        }

        $actorName = $user->full_name ?: $user->username;
        $command->update([
            'status' => 'cancelled',
            'result_message' => "Dibatalkan oleh {$actorName}",
            'executed_at' => now(),
        ]);

        ActivityLog::record(
            $user->id,
            $command->device_id,
            'command_cancel',
            "Membatalkan perintah #{$command->id} ({$command->command_type})",
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'Perintah berhasil dibatalkan.',
            'data' => ['command_id' => $command->id, 'status' => 'cancelled'],
        ]);
    }

    private function cancelAllPending(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }

        $user = $request->user();
        if (! $user || ! $user->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.', 'data' => null], 403);
        }

        $actorName = $user->full_name ?: $user->username;
        $updated = Command::where('status', 'pending')->update([
            'status' => 'cancelled',
            'result_message' => "Dibatalkan massal oleh {$actorName}",
            'executed_at' => now(),
        ]);

        if ($updated === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada perintah berstatus Pending untuk dibatalkan.',
                'data' => ['count' => 0],
            ], 400);
        }

        ActivityLog::record(
            $user->id,
            null,
            'command_cancel_all',
            "Membatalkan {$updated} perintah pending secara massal",
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => "{$updated} perintah pending berhasil dibatalkan.",
            'data' => ['count' => $updated],
        ]);
    }

    private function createBulk(string $scope, string $commandType, mixed $payload): JsonResponse
    {
        $userId = Auth::id();
        $normalizedPayload = ($payload !== null && $payload !== '') ? (string) $payload : null;

        if ($commandType === 'wake') {
            $onlineRelays = Device::where('is_active', true)
                ->where('status', 'online')
                ->orderByDesc('last_seen_at')
                ->get(['id', 'hostname', 'ip_address']);

            $offlineTargets = Device::where('is_active', true)
                ->where('status', 'offline')
                ->whereNotNull('mac_address')
                ->where('mac_address', '!=', '')
                ->get(['id', 'hostname', 'ip_address', 'public_ip', 'mac_address']);

            if ($offlineTargets->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada device offline yang memiliki MAC Address.',
                    'data' => null,
                ], 400);
            }

            $now = now();
            $rows = [];

            foreach ($offlineTargets as $target) {
                $subnet = $this->ipv4SubnetPrefix($target->ip_address);
                $matchedRelay = $subnet !== null
                    ? $onlineRelays->first(fn ($r) => $this->ipv4SubnetPrefix($r->ip_address) === $subnet)
                    : $onlineRelays->first();

                if ($matchedRelay) {
                    $rows[] = [
                        'device_id' => $matchedRelay->id,
                        'user_id' => $userId,
                        'command_type' => 'wake',
                        'payload' => $target->mac_address,
                        'status' => 'pending',
                        'result_message' => null,
                        'sent_at' => null,
                        'executed_at' => null,
                        'created_at' => $now,
                    ];
                } elseif ($this->sendDirectWolPacket((string) $target->mac_address, $target->ip_address, $target->public_ip)) {
                    $rows[] = [
                        'device_id' => $target->id,
                        'user_id' => $userId,
                        'command_type' => 'wake',
                        'payload' => $target->mac_address,
                        'status' => 'executed',
                        'result_message' => "Magic Packet WoL ({$target->mac_address}) dikirim langsung dari server.",
                        'sent_at' => $now,
                        'executed_at' => $now,
                        'created_at' => $now,
                    ];
                }
            }

            if (empty($rows)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim perintah Wake-on-LAN.',
                    'data' => null,
                ], 500);
            }

            Command::insert($rows);

            return response()->json([
                'success' => true,
                'message' => 'Perintah Nyalakan PC dikirim untuk ' . count($rows) . ' device offline.',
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

    private function ipv4SubnetPrefix(?string $ip): ?string
    {
        $ip = trim((string) $ip);
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return null;
        }
        if (str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.')) {
            return null;
        }

        $parts = explode('.', $ip);

        return "{$parts[0]}.{$parts[1]}.{$parts[2]}.";
    }

    private function findWolRelayDevice(Device $targetDevice): ?Device
    {
        $subnet = $this->ipv4SubnetPrefix($targetDevice->ip_address);

        $query = Device::where('is_active', true)
            ->where('status', 'online')
            ->where('id', '!=', $targetDevice->id);

        if ($subnet !== null) {
            return $query->where('ip_address', 'like', $subnet . '%')
                ->orderByDesc('last_seen_at')
                ->first();
        }

        return $query->orderByDesc('last_seen_at')->first();
    }

    private function sendDirectWolPacket(string $macAddress, ?string $targetIp = null, ?string $publicIp = null): bool
    {
        $cleaned = preg_replace('/[^0-9A-Fa-f]/', '', $macAddress) ?? '';
        if (strlen($cleaned) !== 12) {
            return false;
        }

        $macBytes = @hex2bin($cleaned);
        if ($macBytes === false) {
            return false;
        }

        $packet = str_repeat("\xFF", 6) . str_repeat($macBytes, 16);
        $broadcastTargets = ['255.255.255.255'];

        if ($targetIp && filter_var($targetIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $targetIp);
            if (count($parts) === 4 && $parts[0] !== '127') {
                $broadcastTargets[] = "{$parts[0]}.{$parts[1]}.{$parts[2]}.255";
            }
        }

        // Support Wake-on-WAN: send UDP port 9/7 Magic Packet to the device's Public IP
        // (works from Cloud VPS when school router/MikroTik forwards UDP 9 -> LAN broadcast)
        if ($publicIp && filter_var($publicIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $broadcastTargets[] = trim($publicIp);
        }

        $sent = false;
        if (function_exists('socket_create')) {
            $sock = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
            if ($sock !== false) {
                @socket_set_option($sock, SOL_SOCKET, SO_BROADCAST, 1);
                foreach (array_unique($broadcastTargets) as $target) {
                    foreach ([9, 7] as $port) {
                        if (@socket_sendto($sock, $packet, strlen($packet), 0, $target, $port) !== false) {
                            $sent = true;
                        }
                    }
                }
                @socket_close($sock);
            }
        }

        return $sent;
    }
}
