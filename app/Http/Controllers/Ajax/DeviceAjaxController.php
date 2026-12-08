<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Employee;
use App\Services\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeviceAjaxController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        return match ((string) $request->query('action', '')) {
            'list' => $this->list($request),
            'detail' => $this->detail($request),
            'employees' => $this->employees(),
            'create' => $this->create($request),
            'update' => $this->update($request),
            'delete' => $this->delete($request),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    private function list(Request $request): JsonResponse
    {
        AlertService::syncOfflineStatusesIfDue();

        $query = DB::table('devices as d')
            ->leftJoin('employees as e', 'e.id', '=', 'd.employee_id')
            ->where('d.is_active', 1)
            ->select(
                'd.id', 'd.agent_uuid', 'd.hostname', 'd.computer_name',
                'd.mac_address', 'd.ip_address', 'd.public_ip', 'd.server_url', 'd.os_name',
                'd.os_version', 'd.agent_version', 'd.status', 'd.last_seen_at',
                'd.registered_at', 'd.employee_id', 'e.full_name as employee_name'
            );

        $status = trim((string) $request->query('status', ''));
        if (in_array($status, ['online', 'offline'], true)) {
            $query->where('d.status', $status);
        }

        $employeeId = (int) $request->query('employee_id', 0);
        if ($employeeId > 0) {
            $query->where('d.employee_id', $employeeId);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('d.hostname', 'like', $like)
                    ->orWhere('d.computer_name', 'like', $like)
                    ->orWhere('d.ip_address', 'like', $like)
                    ->orWhere('d.agent_version', 'like', $like)
                    ->orWhere('e.full_name', 'like', $like);
            });
        }

        $rows = $query->orderBy('d.hostname')->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function detail(Request $request): JsonResponse
    {
        $deviceId = (int) $request->query('device_id', 0);
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'Device ID tidak valid.', 'data' => null], 400);
        }

        $device = DB::table('devices as d')
            ->leftJoin('employees as e', 'e.id', '=', 'd.employee_id')
            ->where('d.id', $deviceId)
            ->where('d.is_active', 1)
            ->select(
                'd.id', 'd.agent_uuid', 'd.api_token', 'd.hostname', 'd.computer_name',
                'd.mac_address', 'd.ip_address', 'd.public_ip', 'd.server_url', 'd.os_name', 'd.os_version',
                'd.os_build', 'd.serial_number', 'd.agent_version', 'd.status', 'd.last_seen_at',
                'd.registered_at', 'd.employee_id', 'e.full_name as employee_name'
            )
            ->first();

        if (! $device) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        if (! $request->user()?->hasRole(['super_admin', 'admin'])) {
            $device->api_token = null;
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $device]);
    }

    private function employees(): JsonResponse
    {
        $rows = Employee::where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name']);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function create(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }
        if (! $request->user()?->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat menambah device.', 'data' => null], 403);
        }

        $body = $request->all();
        if (empty($body['hostname'])) {
            return response()->json(['success' => false, 'message' => 'Hostname diperlukan.', 'data' => null], 400);
        }

        $rawUuid = trim((string) ($body['agent_uuid'] ?? ''));
        if ($rawUuid !== '' && ! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $rawUuid)) {
            return response()->json(['success' => false, 'message' => 'Format agent_uuid tidak valid.', 'data' => null], 422);
        }

        $rawToken = trim((string) ($body['api_token'] ?? ''));
        if ($rawToken !== '' && ! preg_match('/^[A-Za-z0-9_-]{16,128}$/', $rawToken)) {
            return response()->json(['success' => false, 'message' => 'Format api_token tidak valid.', 'data' => null], 422);
        }

        $serverUrl = $this->normalizeServerUrl($body['server_url'] ?? null);
        if (! empty($body['server_url']) && $serverUrl === null) {
            return response()->json(['success' => false, 'message' => 'Format server_url tidak valid (hanya http/https tanpa karakter khusus).', 'data' => null], 422);
        }

        $device = Device::create([
            'employee_id' => ! empty($body['employee_id']) ? (int) $body['employee_id'] : null,
            'agent_uuid' => $rawUuid !== '' ? $rawUuid : (string) Str::uuid(),
            'api_token' => $rawToken !== '' ? $rawToken : bin2hex(random_bytes(20)),
            'hostname' => (string) $body['hostname'],
            'computer_name' => ($body['computer_name'] ?? '') !== '' ? (string) $body['computer_name'] : null,
            'mac_address' => ($body['mac_address'] ?? '') !== '' ? (string) $body['mac_address'] : null,
            'ip_address' => ($body['ip_address'] ?? '') !== '' ? (string) $body['ip_address'] : null,
            'public_ip' => ($body['public_ip'] ?? '') !== '' ? (string) $body['public_ip'] : null,
            'server_url' => $serverUrl,
            'os_name' => ($body['os_name'] ?? '') !== '' ? (string) $body['os_name'] : null,
            'os_version' => ($body['os_version'] ?? '') !== '' ? (string) $body['os_version'] : null,
            'os_build' => ($body['os_build'] ?? '') !== '' ? (string) $body['os_build'] : null,
            'serial_number' => ($body['serial_number'] ?? '') !== '' ? (string) $body['serial_number'] : null,
            'agent_version' => ($body['agent_version'] ?? '') !== '' ? (string) $body['agent_version'] : null,
            'status' => in_array($body['status'] ?? 'offline', ['online', 'offline'], true) ? ($body['status'] ?? 'offline') : 'offline',
            'last_seen_at' => ! empty($body['last_seen_at']) ? $body['last_seen_at'] : null,
            'registered_at' => now(),
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['device_id' => $device->id]]);
    }

    private function update(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }
        if (! $request->user()?->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat mengubah device.', 'data' => null], 403);
        }

        $body = $request->all();
        $deviceId = (int) ($body['id'] ?? 0);

        if ($deviceId <= 0 || empty($body['hostname'])) {
            return response()->json(['success' => false, 'message' => 'Device ID dan hostname diperlukan.', 'data' => null], 400);
        }

        $device = Device::where('id', $deviceId)->where('is_active', true)->first();
        if (! $device) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        $rawUuid = trim((string) ($body['agent_uuid'] ?? ''));
        if ($rawUuid !== '' && ! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $rawUuid)) {
            return response()->json(['success' => false, 'message' => 'Format agent_uuid tidak valid.', 'data' => null], 422);
        }

        $rawToken = trim((string) ($body['api_token'] ?? ''));
        if ($rawToken !== '' && ! preg_match('/^[A-Za-z0-9_-]{16,128}$/', $rawToken)) {
            return response()->json(['success' => false, 'message' => 'Format api_token tidak valid.', 'data' => null], 422);
        }

        $serverUrl = $this->normalizeServerUrl($body['server_url'] ?? null);
        if (! empty($body['server_url']) && $serverUrl === null) {
            return response()->json(['success' => false, 'message' => 'Format server_url tidak valid (hanya http/https tanpa karakter khusus).', 'data' => null], 422);
        }

        $device->update([
            'employee_id' => ! empty($body['employee_id']) ? (int) $body['employee_id'] : null,
            'agent_uuid' => $rawUuid !== '' ? $rawUuid : $device->agent_uuid,
            'api_token' => $rawToken !== '' ? $rawToken : $device->api_token,
            'hostname' => (string) $body['hostname'],
            'computer_name' => ($body['computer_name'] ?? '') !== '' ? (string) $body['computer_name'] : null,
            'mac_address' => ($body['mac_address'] ?? '') !== '' ? (string) $body['mac_address'] : null,
            'ip_address' => ($body['ip_address'] ?? '') !== '' ? (string) $body['ip_address'] : null,
            'public_ip' => ($body['public_ip'] ?? '') !== '' ? (string) $body['public_ip'] : null,
            'server_url' => $serverUrl,
            'os_name' => ($body['os_name'] ?? '') !== '' ? (string) $body['os_name'] : null,
            'os_version' => ($body['os_version'] ?? '') !== '' ? (string) $body['os_version'] : null,
            'os_build' => ($body['os_build'] ?? '') !== '' ? (string) $body['os_build'] : null,
            'serial_number' => ($body['serial_number'] ?? '') !== '' ? (string) $body['serial_number'] : null,
            'agent_version' => ($body['agent_version'] ?? '') !== '' ? (string) $body['agent_version'] : null,
            'status' => in_array($body['status'] ?? 'offline', ['online', 'offline'], true) ? ($body['status'] ?? 'offline') : 'offline',
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['device_id' => $deviceId]]);
    }

    private function delete(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }
        if (! $request->user()?->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat menghapus device.', 'data' => null], 403);
        }

        $deviceId = (int) $request->input('id', 0);
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'Device ID tidak valid.', 'data' => null], 400);
        }

        $updated = Device::where('id', $deviceId)->where('is_active', true)->update(['is_active' => false]);
        if ($updated === 0) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan atau sudah dihapus.', 'data' => null], 404);
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['device_id' => $deviceId]]);
    }

    private function normalizeServerUrl(mixed $value): ?string
    {
        $url = trim((string) ($value ?? ''));
        if ($url === '') {
            return null;
        }

        if (preg_match('/[\r\n\x00\'"`<>]/', $url)) {
            return null;
        }

        $url = rtrim($url, '/');
        $url = preg_replace('#/agent$#i', '', $url) ?? $url;

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return $url;
    }
}
