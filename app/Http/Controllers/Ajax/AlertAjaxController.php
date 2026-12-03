<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Services\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlertAjaxController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        return match ((string) $request->query('action', '')) {
            'list' => $this->list($request),
            'resolve' => $this->resolve($request),
            default => response()->json(['success' => false, 'message' => 'Action tidak dikenal.', 'data' => null], 400),
        };
    }

    private function list(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', 'active');
        if (! in_array($status, ['active', 'resolved'], true)) {
            return response()->json(['success' => false, 'message' => 'Status alert tidak valid.', 'data' => null], 400);
        }

        $rows = DB::table('alerts as a')
            ->join('devices as d', 'd.id', '=', 'a.device_id')
            ->where('a.is_resolved', $status === 'resolved' ? 1 : 0)
            ->select(
                'a.id', 'd.hostname', 'a.alert_type', 'a.message',
                'a.severity', 'a.is_resolved', 'a.created_at', 'a.resolved_at'
            )
            ->orderByDesc('a.created_at')
            ->get();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $rows]);
    }

    private function resolve(Request $request): JsonResponse
    {
        if (! $request->isMethod('post')) {
            return response()->json(['success' => false, 'message' => 'Method tidak diizinkan.', 'data' => null], 405);
        }

        if (! $request->user()?->hasRole(['super_admin', 'admin'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat menyelesaikan alert.', 'data' => null], 403);
        }

        $alertId = (int) $request->input('alert_id', 0);
        if ($alertId <= 0) {
            return response()->json(['success' => false, 'message' => 'alert_id diperlukan.', 'data' => null], 400);
        }

        if (! AlertService::resolveAlert($alertId)) {
            return response()->json(['success' => false, 'message' => 'Alert tidak ditemukan atau sudah diselesaikan.', 'data' => null], 404);
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['message' => 'Alert berhasil diselesaikan.']]);
    }
}
