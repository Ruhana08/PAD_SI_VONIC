<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePolling extends Model
{
    protected $table = 'periode_polling';

    protected $primaryKey = 'id_periode';

    public $timestamps = false;

    protected $fillable = [
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'is_public',
        'mode_kelompok',
        'config',
        'created_by',
    ];

    protected $casts = [
        'config'    => 'array',
        'is_public' => 'boolean',
    ];

    protected $appends = [
        'pilihan_kelompok',
        'status_tampil',
    ];

    public function getPilihanKelompokAttribute()
    {
        return $this->mode_kelompok;
    }

    public function setPilihanKelompokAttribute($value)
    {
        $this->attributes['mode_kelompok'] = $value;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function paketWisata()
    {
        return $this->belongsToMany(
            PaketWisata::class,
            'periode_paket_wisata',
            'id_periode',
            'id_paket'
        );
    }

    public function desainKaos()
    {
        return $this->belongsToMany(
            DesainKaos::class,
            'periode_kaos',
            'id_periode',
            'id_kaos'
        );
    }

    public function partisipasi()
    {
        return $this->hasMany(Partisipasi::class, 'id_periode', 'id_periode');
    }

    public function getStartAt(): \Carbon\Carbon
    {
        $cfg = is_array($this->config) ? $this->config : [];
        $startTime = $cfg['start_time'] ?? '00:00';
        return \Carbon\Carbon::parse($this->tanggal_mulai . ' ' . $startTime, 'Asia/Jakarta');
    }

    public function getEndAt(): \Carbon\Carbon
    {
        $cfg = is_array($this->config) ? $this->config : [];
        $endTime = $cfg['end_time'] ?? '23:59';
        $dt = \Carbon\Carbon::parse($this->tanggal_selesai . ' ' . $endTime, 'Asia/Jakarta');
        if (strlen((string) $endTime) === 5) {
            $dt->endOfMinute();
        }
        return $dt;
    }

    public function isStarted(): bool
    {
        return now('Asia/Jakarta')->gte($this->getStartAt());
    }

    public function hasEnded(): bool
    {
        return now('Asia/Jakarta')->gte($this->getEndAt());
    }

    /**
     * Status tampilan yang dihitung dari waktu — tidak butuh cron.
     * draft   → 'Draft'
     * aktif   + belum dimulai → 'Terjadwal'
     * aktif   + sedang berjalan → 'Aktif'
     * aktif   + sudah lewat (nyangkut) → 'Selesai'
     * selesai (force-finish) → 'Selesai'
     */
    public function getStatusTampilAttribute(): string
    {
        if ($this->status === 'draft') return 'Draft';
        if ($this->status === 'selesai') return 'Selesai';
        // status = 'aktif' — hitung dari waktu
        $now = now('Asia/Jakarta');
        if ($now->lt($this->getStartAt())) return 'Terjadwal';
        if ($now->lte($this->getEndAt()))  return 'Aktif';
        return 'Selesai'; // aktif di DB tapi waktunya sudah lewat
    }

    public function bolehEditIsi(): bool
    {
        return in_array($this->status_tampil, ['Draft', 'Terjadwal'], true);
    }

    public function bolehEditTanggal(): bool
    {
        return in_array($this->status_tampil, ['Draft', 'Terjadwal', 'Aktif'], true);
    }

    public function bolehBatalkanJadwal(): bool
    {
        return $this->status_tampil === 'Terjadwal';
    }

    public function bolehAkhiri(): bool
    {
        return $this->status_tampil === 'Aktif';
    }

    public function bolehHapus(): bool
    {
        return in_array($this->status_tampil, ['Draft', 'Selesai'], true);
    }

    /**
     * Ambil polling aktif untuk tampilan Admin (prioritaskan yang sedang berjalan,
     * lalu yang sudah dimulai namun menunggu pengumuman hasil; abaikan yang masih Terjadwal).
     */
    public static function getAktifUntukAdmin(array $with = []): ?self
    {
        $query = self::query();
        if (! empty($with)) {
            $query->with($with);
        }

        $candidates = $query->where('status', 'aktif')
            ->orderByDesc('id_periode')
            ->get();

        $running = $candidates->first(fn (self $p) => $p->isStarted() && ! $p->hasEnded());
        if ($running) {
            return $running;
        }

        return $candidates->first(fn (self $p) => $p->isStarted());
    }
}