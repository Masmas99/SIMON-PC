<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.dashboard');
    }

    public function devices(): View
    {
        return view('pages.devices');
    }

    public function monitoringRealtime(): View
    {
        return view('pages.monitoring.realtime');
    }

    public function monitoringHistory(): View
    {
        return view('pages.monitoring.history');
    }

    public function monitoringMap(): View
    {
        return view('pages.monitoring.map');
    }

    public function hardware(): View
    {
        return view('pages.hardware');
    }

    public function software(): View
    {
        return view('pages.software');
    }

    public function commands(): View
    {
        return view('pages.commands');
    }

    public function alerts(): View
    {
        return view('pages.alerts');
    }

    public function reports(): View
    {
        $summary = [
            'devices' => DB::table('devices')->where('is_active', 1)->count(),
            'online_devices' => DB::table('devices')->where('is_active', 1)->where('status', 'online')->count(),
            'offline_devices' => DB::table('devices')->where('is_active', 1)->where('status', 'offline')->count(),
            'employees' => DB::table('employees')->where('is_active', 1)->count(),
            'divisions' => DB::table('divisions')->count(),
            'users' => DB::table('users')->count(),
        ];

        $alerts = DB::table('alerts as a')
            ->join('devices as d', 'd.id', '=', 'a.device_id')
            ->select('a.id', 'a.message', 'a.severity', 'a.created_at', 'd.hostname')
            ->orderByDesc('a.created_at')
            ->limit(8)
            ->get();

        $activity = DB::table('activity_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.user_id')
            ->select('al.id', 'al.action', 'al.description', 'al.created_at', 'u.full_name')
            ->orderByDesc('al.created_at')
            ->limit(8)
            ->get();

        return view('pages.reports', compact('summary', 'alerts', 'activity'));
    }

    public function divisions(): View
    {
        $divisions = Division::orderBy('name')->get();

        return view('pages.divisions', compact('divisions'));
    }

    public function employees(): View
    {
        $employees = DB::table('employees as e')
            ->leftJoin('divisions as d', 'd.id', '=', 'e.division_id')
            ->where('e.is_active', 1)
            ->select(
                'e.id', 'e.employee_code', 'e.full_name', 'e.position',
                'e.email', 'e.phone', 'e.is_active', 'e.created_at',
                'd.id as division_id', 'd.name as division_name'
            )
            ->orderBy('e.full_name')
            ->get();

        $divisions = Division::orderBy('name')->get();

        return view('pages.employees', compact('employees', 'divisions'));
    }

    public function users(): View
    {
        $users = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->select(
                'u.id', 'u.full_name', 'u.username', 'u.email', 'u.is_active',
                'u.last_login_at', 'u.created_at', 'r.id as role_id', 'r.name as role_name'
            )
            ->orderBy('u.full_name')
            ->get();

        $roles = Role::orderBy('id')->get();

        return view('pages.users', compact('users', 'roles'));
    }

    public function settings(): View
    {
        return view('pages.settings');
    }
}
