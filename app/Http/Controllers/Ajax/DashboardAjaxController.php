<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Services\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardAjaxController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        AlertService::syncOfflineStatusesIfDue();

        return match ((string) $request->query('action', '')) {
            'stats' => $this->stats(),
            'trend' => $this->trend(),
            'activity' => $this->activity(),
            'commands' => $this->commands(),
            'devices' => $this->devices(),
            'alerts_summary' => $this->alertsSummary(),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    private function stats(): JsonResponse
    {
        $since = now()->subMinutes(10)->format('Y-m-d H:i:s');
        $avg = DB::selectOne("
            SELECT AVG(latest.cpu_usage) AS avg_cpu,
                   AVG(latest.ram_usage) AS avg_ram,
                   AVG(latest.disk_usage) AS avg_disk
            FROM (
                SELECT dm.device_id, dm.cpu_usage, dm.ram_usage, dm.disk_usage,
                       ROW_NUMBER() OVER (PARTITION BY dm.device_id ORDER BY dm.recorded_at DESC) AS rn
                FROM device_monitoring dm
                WHERE dm.recorded_at >= ?
            ) latest
            WHERE latest.rn = 1
        ", [$since]);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'total_devices' => DB::table('devices')->where('is_active', 1)->count(),
                'online_devices' => DB::table('devices')->where('is_active', 1)->where('status', 'online')->count(),
                'offline_devices' => DB::table('devices')->where('is_active', 1)->where('status', 'offline')->count(),
                'total_employees' => DB::table('employees')->where('is_active', 1)->count(),
                'total_commands' => DB::table('commands')->count(),
                'avg_cpu' => round((float) ($avg->avg_cpu ?? 0), 1),
                'avg_ram' => round((float) ($avg->avg_ram ?? 0), 1),
                'avg_disk' => round((float) ($avg->avg_disk ?? 0), 1),
                'active_alerts' => DB::table('alerts')->where('is_resolved', 0)->count(),
            ],
        ]);
    }

    private function trend(): JsonResponse
    {
        $totalActive = DB::table('devices')->where('is_active', 1)->count();
        $now = now()->startOfHour();
        $start = $now->copy()->subHours(23);

        $records = DB::table('device_monitoring as dm')
            ->join('devices as d', 'd.id', '=', 'dm.device_id')
            ->where('d.is_active', 1)
            ->where('dm.recorded_at', '>=', $start->format('Y-m-d H:i:s'))
            ->select('dm.device_id', 'dm.recorded_at')
            ->get();

        $hourlyDevices = [];
        foreach ($records as $row) {
            $hourKey = substr((string) $row->recorded_at, 0, 13); // YYYY-MM-DD HH
            $hourlyDevices[$hourKey][$row->device_id] = true;
        }

        $result = [];
        for ($i = 23; $i >= 0; $i--) {
            $bucket = $now->copy()->subHours($i);
            $hourKey = $bucket->format('Y-m-d H');
            $online = isset($hourlyDevices[$hourKey]) ? count($hourlyDevices[$hourKey]) : 0;
            $offline = max($totalActive - $online, 0);

            $result[] = [
                'hour_label' => $bucket->format('H:00'),
                'online_devices' => $online,
                'offline_devices' => $offline,
                'total_devices' => $totalActive,
            ];
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $result]);
    }

    private function activity(): JsonResponse
    {
        $rows = DB::table('activity_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.user_id')
            ->select('al.action', 'al.description', 'al.created_at', 'u.full_name as user_name')
            ->orderByDesc('al.created_at')
            ->limit(10)
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function commands(): JsonResponse
    {
        $rows = DB::table('commands as c')
            ->join('devices as d', 'd.id', '=', 'c.device_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->select('c.command_type', 'c.status', 'c.created_at', 'd.hostname', 'u.full_name as user_name')
            ->orderByDesc('c.created_at')
            ->limit(8)
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function devices(): JsonResponse
    {
        $rows = DB::table('devices as d')
            ->leftJoin('employees as e', 'e.id', '=', 'd.employee_id')
            ->where('d.is_active', 1)
            ->select('d.id', 'd.hostname', 'd.ip_address', 'd.status', 'd.last_seen_at', 'e.full_name as employee_name')
            ->orderByDesc('d.last_seen_at')
            ->limit(8)
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function alertsSummary(): JsonResponse
    {
        $alerts = DB::table('alerts as a')
            ->join('devices as d', 'd.id', '=', 'a.device_id')
            ->where('a.is_resolved', 0)
            ->select('a.id', 'a.message', 'a.severity', 'a.created_at', 'd.hostname')
            ->orderByDesc('a.created_at')
            ->limit(6)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'total' => DB::table('alerts')->where('is_resolved', 0)->count(),
                'alerts' => $alerts,
            ],
        ]);
    }
}
