<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user && ! $user->isAktif()) {
            $user->tokens()->delete();

            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif atau diblokir.',
                'data'    => null,
            ], 403);
        }

        return $next($request);
    }
}