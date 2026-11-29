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
        AlertService::processOfflineAlerts();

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
        $rows = DB::select("
            WITH hours AS (
                SELECT 0 AS h UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7
                UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11
                UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
                UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19
                UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23
            )
            SELECT DATE_FORMAT(bucket.ts, '%H:00') AS hour_label,
                   ROUND(AVG(dm.cpu_usage), 1) AS avg_cpu,
                   ROUND(AVG(dm.ram_usage), 1) AS avg_ram,
                   ROUND(AVG(dm.disk_usage), 1) AS avg_disk,
                   ROUND(AVG(dm.internet_speed_mbps), 1) AS avg_network
            FROM (
                SELECT DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'), INTERVAL h HOUR) AS ts
                FROM hours
            ) AS bucket
            LEFT JOIN device_monitoring dm
                ON dm.recorded_at >= bucket.ts
               AND dm.recorded_at < bucket.ts + INTERVAL 1 HOUR
            GROUP BY bucket.ts, DATE_FORMAT(bucket.ts, '%H:00')
            ORDER BY bucket.ts ASC
        ");

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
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
