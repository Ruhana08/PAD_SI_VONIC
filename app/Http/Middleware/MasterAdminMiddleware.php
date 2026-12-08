<?php

namespace App\Http\Middleware;

use App\Models\Notifikasi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MasterAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || !Auth::user()->isMasterAdmin()) {
            if (Auth::check()) {
                $u = Auth::user();
                Notifikasi::kirimKeMasterAdmin(
                    'Akses Master Admin Ditolak',
                    "{$u->nama} ({$u->email}) mencoba mengakses menu khusus Master Admin (/" . $request->path() . ') pada ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB.',
                    '/admin/kelola-admin'
                );
            }
            return redirect()->route('admin.dashboard')
                ->with('error', 'Akses ditolak. Halaman ini khusus Master Admin.');
        }

        return $next($request);
    }
}
