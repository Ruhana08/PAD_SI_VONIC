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
        if (!Auth::check()) {
            return redirect()->route('admin.login')
                ->with('error', 'Silakan login sebagai admin terlebih dahulu.');
        }

        if (!Auth::user()->isAdmin()) {
            $u = Auth::user();
            Notifikasi::kirimKeMasterAdmin(
                'Akses Halaman Admin Ditolak',
                "{$u->nama} ({$u->email}) mencoba mengakses halaman admin (/" . $request->path() . ') pada ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB.',
                '/admin/notifikasi'
            );
            return redirect()->route('home')
                ->with('error', 'Akses ditolak. Halaman ini khusus Administrator.');
        }

        return $next($request);
    }
}
