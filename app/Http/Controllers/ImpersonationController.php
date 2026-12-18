<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function stop(Request $request)
    {
        $adminId = $request->session()->pull('impersonator_id');
        $managedUserId = $request->session()->pull('impersonated_user_id');
        $admin = $adminId ? User::whereKey($adminId)->where('role', 'yönetici')->where('is_suspended', false)->first() : null;

        if (! $admin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Yönetici oturumu geri yüklenemedi. Lütfen yeniden giriş yapın.']);
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return $managedUserId && User::whereKey($managedUserId)->exists()
            ? redirect()->route('admin.users.show', $managedUserId)
            : redirect()->route('admin.users.index');
    }
}
