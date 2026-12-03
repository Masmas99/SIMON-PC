<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SettingsAjaxController extends Controller
{
    public function updatePassword(Request $request): JsonResponse
    {
        $oldPassword = (string) $request->input('old_password', '');
        $password = (string) $request->input('password', '');

        if ($oldPassword === '') {
            return response()->json(['success' => false, 'message' => 'Password lama wajib diisi.', 'data' => null], 400);
        }
        if (strlen($password) < 8) {
            return response()->json(['success' => false, 'message' => 'Password baru minimal 8 karakter.', 'data' => null], 422);
        }

        $user = $request->user();
        if (! $user || ! Hash::check($oldPassword, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Password lama tidak cocok.', 'data' => null], 400);
        }

        $user->update(['password' => $password]);
        $user->forceFill(['remember_token' => null])->save();

        $request->session()->regenerate();
        $currentSessionId = $request->session()->getId();

        try {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        } catch (\Throwable) {
            // Session driver may not be database
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => ['updated' => true]]);
    }
}
