<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterAjaxController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $action = (string) $request->query('action', '');
        $user = $request->user();

        $superAdminActions = ['users', 'roles', 'create_user', 'update_user', 'delete_user'];
        if (in_array($action, $superAdminActions, true) && ! $user?->hasRole('super_admin')) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengakses resource ini.', 'data' => null], 403);
        }

        $writeActions = [
            'create_division', 'update_division', 'delete_division',
            'create_employee', 'update_employee', 'delete_employee',
            'create_user', 'update_user', 'delete_user',
        ];
        if (in_array($action, $writeActions, true) && ! $request->isMethod('post')) {
            return $this->fail('Method tidak diizinkan.', 405);
        }

        return match ($action) {
            'divisions' => $this->ok(Division::orderBy('name')->get()),
            'create_division' => $this->createDivision($request),
            'update_division' => $this->updateDivision($request),
            'delete_division' => $this->deleteDivision($request),
            'employees' => $this->listEmployees(),
            'create_employee' => $this->createEmployee($request),
            'update_employee' => $this->updateEmployee($request),
            'delete_employee' => $this->deleteEmployee($request),
            'users' => $this->listUsers(),
            'roles' => $this->ok(Role::orderBy('id')->get(['id', 'name', 'slug'])),
            'create_user' => $this->createUser($request),
            'update_user' => $this->updateUser($request),
            'delete_user' => $this->deleteUser($request),
            default => $this->fail('Action tidak dikenal.', 400),
        };
    }

    private function createDivision(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return $this->fail('Nama divisi wajib diisi.');
        }
        if (Division::where('name', $name)->exists()) {
            return $this->fail('Nama divisi sudah ada.');
        }

        $division = Division::create([
            'name' => $name,
            'description' => $request->input('description') !== null ? trim((string) $request->input('description')) : null,
        ]);

        return $this->ok(['id' => $division->id]);
    }

    private function updateDivision(Request $request): JsonResponse
    {
        $id = (int) $request->input('id', 0);
        $name = trim((string) $request->input('name', ''));
        if ($id <= 0 || $name === '') {
            return $this->fail('Data divisi tidak valid.');
        }
        if (Division::where('name', $name)->where('id', '!=', $id)->exists()) {
            return $this->fail('Nama divisi sudah ada.');
        }

        Division::where('id', $id)->update([
            'name' => $name,
            'description' => $request->input('description') !== null ? trim((string) $request->input('description')) : null,
        ]);

        return $this->ok(['id' => $id]);
    }

    private function deleteDivision(Request $request): JsonResponse
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return $this->fail('ID divisi tidak valid.');
        }
        Division::where('id', $id)->delete();

        return $this->ok(['id' => $id]);
    }

    private function listEmployees(): JsonResponse
    {
        $rows = DB::table('employees as e')
            ->leftJoin('divisions as d', 'd.id', '=', 'e.division_id')
            ->where('e.is_active', 1)
            ->select(
                'e.id', 'e.employee_code', 'e.full_name', 'e.position',
                'e.email', 'e.phone', 'e.is_active', 'e.created_at',
                'd.id as division_id', 'd.name as division_name'
            )
            ->orderBy('e.full_name')
            ->get();

        return $this->ok($rows);
    }

    private function createEmployee(Request $request): JsonResponse
    {
        $fullName = trim((string) $request->input('full_name', ''));
        if ($fullName === '') {
            return $this->fail('Nama karyawan wajib diisi.');
        }

        $code = trim((string) $request->input('employee_code', ''));
        if ($code !== '' && Employee::where('employee_code', $code)->where('is_active', true)->exists()) {
            return $this->fail('Kode pegawai sudah terdaftar.');
        }

        $employee = Employee::create([
            'division_id' => $request->filled('division_id') ? (int) $request->input('division_id') : null,
            'employee_code' => $code !== '' ? $code : null,
            'full_name' => $fullName,
            'position' => $request->input('position') ?: null,
            'email' => $request->input('email') ?: null,
            'phone' => $request->input('phone') ?: null,
            'photo' => $request->input('photo') ?: null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return $this->ok(['id' => $employee->id]);
    }

    private function updateEmployee(Request $request): JsonResponse
    {
        $id = (int) $request->input('id', 0);
        $fullName = trim((string) $request->input('full_name', ''));
        if ($id <= 0 || $fullName === '') {
            return $this->fail('Data karyawan tidak valid.');
        }

        $code = trim((string) $request->input('employee_code', ''));
        if ($code !== '' && Employee::where('employee_code', $code)->where('id', '!=', $id)->where('is_active', true)->exists()) {
            return $this->fail('Kode pegawai sudah terdaftar.');
        }

        Employee::where('id', $id)->where('is_active', true)->update([
            'division_id' => $request->filled('division_id') ? (int) $request->input('division_id') : null,
            'employee_code' => $code !== '' ? $code : null,
            'full_name' => $fullName,
            'position' => $request->input('position') ?: null,
            'email' => $request->input('email') ?: null,
            'phone' => $request->input('phone') ?: null,
            'photo' => $request->input('photo') ?: null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return $this->ok(['id' => $id]);
    }

    private function deleteEmployee(Request $request): JsonResponse
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return $this->fail('ID karyawan tidak valid.');
        }
        Employee::where('id', $id)->where('is_active', true)->update(['is_active' => false]);

        return $this->ok(['id' => $id]);
    }

    private function listUsers(): JsonResponse
    {
        $rows = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->select(
                'u.id', 'u.full_name', 'u.username', 'u.email', 'u.is_active',
                'u.last_login_at', 'u.created_at', 'r.id as role_id', 'r.name as role_name'
            )
            ->orderBy('u.full_name')
            ->get();

        return $this->ok($rows);
    }

    private function createUser(Request $request): JsonResponse
    {
        $fullName = trim((string) $request->input('full_name', ''));
        $username = trim((string) $request->input('username', ''));
        $email = trim(strtolower((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($fullName === '' || $username === '' || $email === '' || $password === '') {
            return $this->fail('Nama, username, email, dan password wajib diisi.');
        }
        if (strlen($password) < 8) {
            return $this->fail('Password minimal 8 karakter.', 422);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Format email tidak valid.');
        }
        if (User::where('email', $email)->exists()) {
            return $this->fail('Email sudah terdaftar.');
        }
        if (User::where('username', $username)->exists()) {
            return $this->fail('Username sudah terdaftar.');
        }

        $user = User::create([
            'role_id' => (int) $request->input('role_id', 3),
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return $this->ok(['id' => $user->id]);
    }

    private function updateUser(Request $request): JsonResponse
    {
        $id = (int) $request->input('id', 0);
        $fullName = trim((string) $request->input('full_name', ''));
        $username = trim((string) $request->input('username', ''));
        $email = trim(strtolower((string) $request->input('email', '')));

        if ($id <= 0 || $fullName === '' || $username === '' || $email === '') {
            return $this->fail('Data user tidak valid.');
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Format email tidak valid.');
        }
        if (User::where('email', $email)->where('id', '!=', $id)->exists()) {
            return $this->fail('Email sudah terdaftar.');
        }
        if (User::where('username', $username)->where('id', '!=', $id)->exists()) {
            return $this->fail('Username sudah terdaftar.');
        }

        $user = User::find($id);
        if (! $user) {
            return $this->fail('User tidak ditemukan.', 404);
        }

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;
        $updates = [
            'role_id' => (int) $request->input('role_id', 3),
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'is_active' => $isActive,
        ];

        $password = (string) $request->input('password', '');
        if ($password !== '') {
            if (strlen($password) < 8) {
                return $this->fail('Password minimal 8 karakter.', 422);
            }
            $updates['password'] = $password;
        }

        $user->update($updates);

        if (! $isActive || $password !== '') {
            $user->forceFill(['remember_token' => null])->save();
            $this->revokeUserSessions($id);
        }

        return $this->ok(['id' => $id]);
    }

    private function deleteUser(Request $request): JsonResponse
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return $this->fail('ID user tidak valid.');
        }
        $this->revokeUserSessions($id);
        User::where('id', $id)->delete();

        return $this->ok(['id' => $id]);
    }

    private function revokeUserSessions(int $userId): void
    {
        try {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->delete();
        } catch (\Throwable) {
            // Session driver may not be database (e.g., array/file in testing)
        }
    }

    private function ok(mixed $data = null): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'OK', 'data' => $data]);
    }

    private function fail(string $message, int $status = 400): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'data' => null], $status);
    }
}
