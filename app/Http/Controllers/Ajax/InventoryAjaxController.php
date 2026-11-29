<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryAjaxController extends Controller
{
    public function hardware(Request $request): JsonResponse
    {
        return match ((string) $request->query('action', '')) {
            'device_list' => $this->deviceList(),
            'detail' => $this->hardwareDetail($request),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    public function software(Request $request): JsonResponse
    {
        return match ((string) $request->query('action', '')) {
            'device_list' => $this->deviceList(),
            'list' => $this->softwareList($request),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    private function deviceList(): JsonResponse
    {
        $rows = DB::table('devices')
            ->where('is_active', 1)
            ->select('id', 'hostname', 'status')
            ->orderByDesc('status')
            ->orderBy('hostname')
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function hardwareDetail(Request $request): JsonResponse
    {
        $deviceId = (int) $request->query('device_id', 0);
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'Device ID tidak valid.', 'data' => null], 400);
        }

        $detail = DB::table('devices as d')
            ->leftJoin('device_hardware as h', 'h.device_id', '=', 'd.id')
            ->where('d.id', $deviceId)
            ->where('d.is_active', 1)
            ->select(
                'd.id', 'd.hostname', 'd.status', 'd.ip_address', 'd.public_ip',
                'd.mac_address', 'd.os_name', 'd.os_version', 'd.agent_version',
                'h.cpu_model', 'h.cpu_cores', 'h.cpu_threads', 'h.ram_total_mb',
                'h.disk_total_gb', 'h.gpu_model', 'h.motherboard', 'h.bios_version',
                'h.monitor_info', 'h.printer_info', 'h.updated_at'
            )
            ->first();

        if (! $detail) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $detail]);
    }

    private function softwareList(Request $request): JsonResponse
    {
        $deviceId = (int) $request->query('device_id', 0);
        if ($deviceId <= 0) {
            return response()->json(['success' => false, 'message' => 'Device ID tidak valid.', 'data' => null], 400);
        }

        $exists = DB::table('devices')->where('id', $deviceId)->where('is_active', 1)->exists();
        if (! $exists) {
            return response()->json(['success' => false, 'message' => 'Device tidak ditemukan.', 'data' => null], 404);
        }

        $rows = DB::table('device_software')
            ->where('device_id', $deviceId)
            ->select('id', 'name', 'version', 'publisher', 'install_date', 'created_at')
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }
}
