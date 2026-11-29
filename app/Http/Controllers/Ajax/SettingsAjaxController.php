<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsAjaxController extends Controller
{
    public function updatePassword(Request $request): JsonResponse
    {
        $oldPassword = trim((string) $request->input('old_password', ''));
        $password = trim((string) $request->input('password', ''));

        if ($oldPassword === '') {
            return response()->json(['success' => false, 'message' => 'Password lama wajib diisi.', 'data' => null], 400);
        }
        if ($password === '') {
            return response()->json(['success' => false, 'message' => 'Password baru wajib diisi.', 'data' => null], 400);
        }

        $user = $request->user();
        if (! $user || ! Hash::check($oldPassword, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Password lama tidak cocok.', 'data' => null], 400);
        }

        $user->update(['password' => $password]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['updated' => true]]);
    }
}
