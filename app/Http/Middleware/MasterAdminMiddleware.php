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
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user || ! $user->isMasterAdmin()) {
            if ($user) {
                Notifikasi::kirimKeMasterAdmin(
                    'Akses Master Admin Ditolak',
                    "{$user->nama} ({$user->email}) mencoba mengakses menu khusus Master Admin (/" . $request->path() . ') pada ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB.',
                    '/admin/kelola-admin'
                );
            }
            return redirect()->route('admin.dashboard')
                ->with('warning', 'Menu Kelola Admin hanya dapat diakses oleh Master Admin.');
        }

        return $next($request);
    }
}