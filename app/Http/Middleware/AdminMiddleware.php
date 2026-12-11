<?php

namespace App\Http\Middleware;

use App\Models\Notifikasi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login')
                ->with('error', 'Silakan login sebagai admin terlebih dahulu.');
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->isAdmin()) {
            Notifikasi::kirimKeMasterAdmin(
                'Akses Halaman Admin Ditolak',
                "{$user->nama} ({$user->email}) mencoba mengakses halaman admin (/" . $request->path() . ') pada ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB.',
                '/admin/notifikasi'
            );
            return redirect()->route('home')
                ->with('error', 'Akses ditolak. Halaman ini khusus Administrator.');
        }

        if (! $user->isAktif()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->with('error', 'Akun Anda tidak aktif.');
        }

        if ($user->must_change_password
            && ! $request->routeIs('admin.profil', 'admin.profil.update', 'admin.notifikasi.data', 'logout')) {
            return redirect()->route('admin.profil')
                ->with('warning', 'Demi keamanan, silakan ganti kata sandi Anda terlebih dahulu.');
        }
        
        return $next($request);
    }
}
