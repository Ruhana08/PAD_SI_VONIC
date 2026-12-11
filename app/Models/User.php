<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const PASSWORD_REGEX   = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/';
    public const PASSWORD_MESSAGE = 'Kata sandi minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, angka, dan karakter spesial.';

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    const UPDATED_AT = null;

    protected $fillable = [
        'nama',
        'nip',
        'email',
        'password',
        'pekerjaan',
        'unit_kerja',
        'no_telp',
        'foto',
        'kategori',
        'role',
        'status',
        'must_chanbge_password'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'foto_url',
    ];

    public function getFotoUrlAttribute()
    {
        if (!$this->foto) {
            return null;
        }
        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://') || str_starts_with($this->foto, '/')) {
            return $this->foto;
        }
        return url('storage/' . $this->foto);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'master_admin'], true);
    }

        public function isMasterAdmin(): bool
    {
        return $this->role === 'master_admin';
    }

    public function isAktif(): bool
    {
        return strtolower((string) ($this->status ?? 'aktif')) === 'aktif';
    }

    public function periodePolling()
    {
        return $this->hasMany(PeriodePolling::class, 'created_by', 'id_user');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_user', 'id_user');
    }

    public static function passwordRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'confirmed', 'regex:' . self::PASSWORD_REGEX];
    }
}