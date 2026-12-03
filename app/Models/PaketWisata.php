<?php

namespace App\Models;

use App\Models\Concerns\HasPublicFotoUrl;
use Illuminate\Database\Eloquent\Model;

class PaketWisata extends Model
{
    use HasPublicFotoUrl;
    protected $table = 'paket_wisata';

    protected $primaryKey = 'id_paket';

    public $timestamps = false;

    protected $fillable = [
        'nama_destinasi',
        'lokasi',
        'provinsi',
        'kategori',
        'jarak',
        'durasi_perjalanan',
        'benefit',
        'harga',
        'foto',
        'total_kunjungan',
        'hidden_from_library',
    ];

    protected $appends = [
        'foto_url',
    ];

    public function periodePolling()
    {
        return $this->belongsToMany(
            PeriodePolling::class,
            'periode_paket_wisata',
            'id_paket',
            'id_periode'
        );
    }

    public function galeri()
    {
        return $this->hasMany(
            GaleriPaketWisata::class,
            'id_paket',
            'id_paket'
        );
    }
}