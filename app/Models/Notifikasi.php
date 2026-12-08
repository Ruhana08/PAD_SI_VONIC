<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_user',
        'judul',
        'pesan',
        'link',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relasi ke User penerima notifikasi.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Helper statik untuk membuat notifikasi dengan mudah dari Controller / Observer / Event.
     *
     * Contoh penggunaan:
     *   Notifikasi::kirim($idUser, 'Judul', 'Isi pesan', '/voting');
     */
    public static function kirim(int $idUser, string $judul, string $pesan, ?string $link = null): self
    {
        return self::create([
            'id_user' => $idUser,
            'judul'   => $judul,
            'pesan'   => $pesan,
            'link'    => $link,
            'is_read' => false,
        ]);
    }

    /**
     * Kirim notifikasi ke seluruh admin dan master_admin (opsional mengecualikan ID user tertentu).
     */
    public static function kirimKeSemuaAdmin(string $judul, string $pesan, ?string $link = null, ?int $excludeUserId = null): void
    {
        self::kirimByRoles(['admin', 'master_admin'], $judul, $pesan, $link, $excludeUserId);
    }

    /**
     * Kirim notifikasi ke seluruh master_admin (opsional mengecualikan ID user tertentu).
     */
    public static function kirimKeMasterAdmin(string $judul, string $pesan, ?string $link = null, ?int $excludeUserId = null): void
    {
        self::kirimByRoles(['master_admin'], $judul, $pesan, $link, $excludeUserId);
    }

    private static function kirimByRoles(array $roles, string $judul, string $pesan, ?string $link = null, ?int $excludeUserId = null): void
    {
        $query = User::whereIn('role', $roles);
        if ($excludeUserId !== null) {
            $query->where('id_user', '!=', $excludeUserId);
        }

        foreach ($query->get(['id_user']) as $admin) {
            self::kirim($admin->id_user, $judul, $pesan, $link);
        }
    }
}
