<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function showLogin()
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email|ends_with:@mail.ugm.ac.id',
            'password' => 'required|string|min:6',
        ], [
            'email.required'    => 'Email institusi wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.ends_with'   => 'Email admin wajib menggunakan domain @mail.ugm.ac.id.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min'      => 'Kata sandi minimal berjumlah 6 karakter.',
        ]);

        $waktu = now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';
        $ip = $request->ip();

        if ($validator->fails()) {
            $rawEmail = strtolower(trim((string) $request->input('email', '')));
            if ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL) && !str_ends_with($rawEmail, '@mail.ugm.ac.id')) {
                Notifikasi::kirimKeMasterAdmin(
                    'Percobaan Login Admin Ilegal',
                    "Email non-UGM ({$rawEmail}) mencoba masuk ke Panel Admin pada {$waktu} (IP: {$ip}).",
                    '/admin/notifikasi'
                );
            }
            $validator->validate();
        }

        $email = strtolower(trim($request->email));
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', ['admin', 'master_admin'])
            ->first();

        if (!$user) {
            Notifikasi::kirimKeMasterAdmin(
                'Percobaan Login Admin Ilegal',
                "Email tidak terdaftar sebagai admin ({$email}) mencoba masuk ke Panel Admin pada {$waktu} (IP: {$ip}).",
                '/admin/notifikasi'
            );
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Email admin tidak terdaftar di sistem.'], 404);
            }
            return back()->withErrors(['email' => 'Email admin tidak terdaftar di sistem.'])->withInput();
        }

        if (!$user->password || !Hash::check($request->password, $user->password)) {
            Notifikasi::kirimKeMasterAdmin(
                'Gagal Login Admin',
                "Percobaan login ke akun {$user->nama} ({$user->email}) gagal karena kata sandi salah pada {$waktu} (IP: {$ip}).",
                '/admin/notifikasi'
            );
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Kata sandi yang Anda masukkan salah.'], 401);
            }
            return back()->withErrors(['password' => 'Kata sandi yang Anda masukkan salah.'])->withInput();
        }

        if (! $user->isAktif()) {
            $msg = $user->status === 'blokir'
                ? 'Akun Anda diblokir. Hubungi Master Admin.'
                : 'Akun Anda dinonaktifkan. Hubungi Master Admin.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return back()->withErrors(['email' => $msg])->withInput();
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $waktuLogin = now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';
        Notifikasi::kirim(
            $user->id_user,
            'Login Admin Berhasil',
            'Anda masuk ke Panel Admin pada ' . $waktuLogin . '.',
            '/admin/dashboard'
        );
        Notifikasi::kirimKeMasterAdmin(
            'Admin Login',
            $user->nama . ' (' . $user->email . ') baru saja masuk ke Panel Admin pada ' . $waktuLogin . '.',
            '/admin/dashboard',
            $user->id_user
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Login berhasil! Mengalihkan ke Dashboard...',
                'redirect' => route('admin.dashboard'),
            ]);
        }

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Selamat datang kembali di Panel Admin Vonic.');
    }

    public function showForgotPassword()
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email|ends_with:@mail.ugm.ac.id',
        ], [
            'email.required'  => 'Email institusi wajib diisi.',
            'email.email'     => 'Format email tidak valid.',
            'email.ends_with' => 'Email admin wajib menggunakan domain @mail.ugm.ac.id.',
        ]);

        $email = strtolower(trim($request->email));
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', ['admin', 'master_admin'])
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email admin tidak ditemukan di sistem.',
            ], 404);
        }

        $status = Password::broker()->sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'success' => true,
                'message' => 'Tautan reset kata sandi telah dikirim ke email Anda.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __($status) ?: 'Gagal mengirim tautan reset kata sandi. Periksa konfigurasi email.',
        ], 500);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email|ends_with:@mail.ugm.ac.id',
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/', 'confirmed'],
        ], [
            'email.required'     => 'Email institusi wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.ends_with'    => 'Email admin wajib menggunakan domain @mail.ugm.ac.id.',
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.regex'     => 'Kata sandi harus mengandung huruf besar, huruf kecil, angka, dan karakter spesial.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($request->email));
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', ['admin', 'master_admin'])
            ->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Email admin tidak terdaftar di sistem.'])->withInput();
        }

        $status = Password::broker()->reset(
            [
                'email'                 => $user->email,
                'password'              => $request->password,
                'password_confirmation' => $request->password_confirmation,
                'password' => User::passwordRules(),
                'password.regex' => User::PASSWORD_MESSAGE,
                'token'                 => $request->token,
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('admin.login')
                ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
        }

        return back()->withErrors(['email' => __($status)])->withInput();
    }

    public function logout(Request $request)
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isAdmin ? 'admin.login' : 'user.login')
            ->with('success', 'Anda telah berhasil keluar dari sistem (Log Out).');
    }
}
