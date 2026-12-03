<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePolling;
use App\Models\Partisipasi;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PollingArsipController extends Controller
{
    private function paginate($items, Request $request, int $perPage, string $pageName): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query($pageName, 1));

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query(), 'pageName' => $pageName]
        );
    }

    public function index(Request $request)
    {
        $isEmpty     = $request->boolean('empty');
        $noActive    = $request->query('active') === '0';
        $stateFilter = $request->query('state');
        $perPage     = (int) $request->query('per_page', 10);
        if ($perPage <= 0) $perPage = 10;

        if ($isEmpty) {
            $polls   = collect();
            $history = collect();
        } else {
            // Ambil data langsung dari basis data vonicpad
            $query = PeriodePolling::with(['paketWisata.galeri', 'desainKaos.galeri', 'partisipasi']);

            if ($noActive) {
                $query->where('status', '!=', 'aktif');
            }

            if ($stateFilter) {
                $query->where('status', strtolower($stateFilter));
            }

            $dbPolls = $query->orderBy('id_periode', 'desc')->get();

            $getLastUpdatedTs = function ($p) {
                $cfg = is_array($p->config) ? $p->config : [];
                $ts = $cfg['announced_at'] ?? $cfg['force_finished_at'] ?? $p->updated_at ?? $p->tanggal_mulai ?? null;
                return $ts ? strtotime((string) $ts) : 0;
            };

            $polls = $dbPolls->map(function ($p) use ($getLastUpdatedTs) {
                $year = $p->tanggal_mulai ? date('Y', strtotime($p->tanggal_mulai)) : date('Y');
                $startFormatted = $p->tanggal_mulai ? date('d/m/y', strtotime($p->tanggal_mulai)) : '—';
                $endFormatted = $p->tanggal_selesai ? date('d/m/y', strtotime($p->tanggal_selesai)) : '—';

                $statusLabel = $p->status_tampil;

                return [
                    'id'                 => 'POLL-' . str_pad($p->id_periode, 2, '0', STR_PAD_LEFT),
                    'id_periode'         => $p->id_periode,
                    'name'               => $p->nama_periode,
                    'year'               => $year,
                    'start'              => $startFormatted,
                    'end'                => $endFormatted,
                    'status'             => $statusLabel,
                    'boleh_edit_isi'     => $p->bolehEditIsi(),
                    'boleh_edit_tanggal' => $p->bolehEditTanggal(),
                    'boleh_batalkan'     => $p->bolehBatalkanJadwal(),
                    'boleh_akhiri'       => $p->bolehAkhiri(),
                    'boleh_hapus'        => $p->bolehHapus(),
                    'last_updated'       => $getLastUpdatedTs($p),
                    'model'              => $p,
                ];
            });

            // Urutkan prioritas status: Aktif -> Terjadwal -> Draft -> Selesai, lalu berdasarkan terakhir update (terbaru dulu)
            $statusOrder = ['Aktif' => 1, 'Terjadwal' => 2, 'Draft' => 3, 'Selesai' => 4];
            $polls = $polls->sort(function ($a, $b) use ($statusOrder) {
                $ordA = $statusOrder[$a['status']] ?? 99;
                $ordB = $statusOrder[$b['status']] ?? 99;
                if ($ordA !== $ordB) {
                    return $ordA <=> $ordB;
                }
                if ($a['last_updated'] !== $b['last_updated']) {
                    return $b['last_updated'] <=> $a['last_updated'];
                }
                return $b['id_periode'] <=> $a['id_periode'];
            })->values();

            // Riwayat arsip diambil dari polling yang berstatus 'selesai', urut berdasarkan terakhir update (terbaru dulu)
            $completedPolls = $dbPolls->where('status', 'selesai')
                ->sort(function ($a, $b) use ($getLastUpdatedTs) {
                    $tsA = $getLastUpdatedTs($a);
                    $tsB = $getLastUpdatedTs($b);
                    if ($tsA !== $tsB) {
                        return $tsB <=> $tsA;
                    }
                    return $b->id_periode <=> $a->id_periode;
                })
                ->values();

            $history = $completedPolls->map(function ($p) {
                $cfg       = is_array($p->config) ? $p->config : [];
                $snapshot  = is_array($cfg['final_snapshot'] ?? null) ? $cfg['final_snapshot'] : null;
                $totalVotes = $snapshot ? (int) ($snapshot['total_received'] ?? 0) : $p->partisipasi->count();
                $start = $p->tanggal_mulai ? date('d/m/y', strtotime($p->tanggal_mulai)) : '—';
                $end   = $p->tanggal_selesai ? date('d/m/y', strtotime($p->tanggal_selesai)) : '—';
                $announced = is_array($cfg['announced_winners'] ?? null) ? $cfg['announced_winners'] : null;

                if (! $announced && $totalVotes === 0) {
                    return [
                        'id'            => $p->id_periode,
                        'title'         => $p->nama_periode,
                        'description'   => !empty($cfg['description']) ? $cfg['description'] : 'Pemilihan paket wisata dan desain kaos tahunan civitas DTEDI periode ' . date('Y', strtotime($p->tanggal_mulai ?? now())) . '.',
                        'start'         => $start,
                        'end'           => $end,
                        'full_duration' => $start . ' - ' . $end,
                        'participants'  => 0,
                        'peserta_type'  => 'Hasil voting kosong',
                        'public'        => (bool) ($p->is_public ?? true),
                        'kaos'          => null,
                        'wisata'        => null,
                    ];
                }

                // Cari paket wisata pemenang (prioritas hasil resmi yang diumumkan)
                $paketCounts = $p->partisipasi->groupBy('id_paket')->map->count();
                $topPaketId  = ($announced['id_paket'] ?? null) ?: $paketCounts->sortDesc()->keys()->first();
                $wisata      = $p->paketWisata->firstWhere('id_paket', $topPaketId);

                // Cari kaos pemenang (prioritas hasil resmi yang diumumkan)
                $kaosCounts  = $p->partisipasi->groupBy('id_kaos')->map->count();
                $topKaosId   = ($announced['id_kaos'] ?? null) ?: $kaosCounts->sortDesc()->keys()->first();
                $kaos        = $p->desainKaos->firstWhere('id_kaos', $topKaosId);

                $pesertaCounts = $p->partisipasi->groupBy('pilihan_kelompok')->map->count();
                $topPesertaKey = ($announced['peserta'] ?? null) ?: $pesertaCounts->sortDesc()->keys()->first();
                $pesertaKategori = match ($topPesertaKey) {
                    'dipisah'  => 'Dosen dan tendik dipisah',
                    'digabung' => 'Dosen dan tendik digabung',
                    default    => $topPesertaKey ?: 'Belum ada suara',
                };

                $fotoWisata = $wisata && $wisata->foto_url ? $wisata->foto_url : 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80';
                $fotoKaos   = $kaos && $kaos->foto_url ? $kaos->foto_url : 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?auto=format&fit=crop&w=600&q=80';

                $kaosGaleri = $kaos && $kaos->galeri
                    ? $kaos->galeri->pluck('foto_url')->filter()->values()->all()
                    : [];
                $wisataGaleri = $wisata && $wisata->galeri
                    ? $wisata->galeri->pluck('foto_url')->filter()->values()->all()
                    : [];

                $rawDurasi = $wisata && $wisata->durasi_perjalanan ? trim((string) $wisata->durasi_perjalanan) : '';
                $durasiStr = $rawDurasi !== ''
                    ? (preg_match('/^\d+([.,]\d+)?$/', $rawDurasi) ? $rawDurasi . ' Jam' : $rawDurasi)
                    : '—';

                $rawJarak = $wisata && $wisata->jarak ? trim((string) $wisata->jarak) : '';
                $jarakStr = $rawJarak !== ''
                    ? (preg_match('/^\d+([.,]\d+)?$/', $rawJarak) ? $rawJarak . ' Km' : $rawJarak)
                    : '—';

                return [
                    'id'           => $p->id_periode,
                    'title'        => $p->nama_periode,
                    'description'  => !empty($cfg['description']) ? $cfg['description'] : 'Pemilihan paket wisata dan desain kaos tahunan civitas DTEDI periode ' . date('Y', strtotime($p->tanggal_mulai ?? now())) . '.',
                    'start'        => $start,
                    'end'          => $end,
                    'full_duration'=> $start . ' - ' . $end,
                    'participants' => $totalVotes,
                    'peserta_type' => $pesertaKategori,
                    'public'       => (bool) ($p->is_public ?? true),
                    'kaos'         => [
                        'title'    => $kaos->nama_desain ?? 'Kaos Resmi DTEDI',
                        'image'    => $fotoKaos,
                        'gallery'  => $kaosGaleri,
                    ],
                    'wisata'       => [
                        'title'       => $wisata->nama_destinasi ?? 'Destinasi Wisata Pilihan',
                        'kategori'    => $wisata->kategori ?? '—',
                        'provinsi'    => $wisata->provinsi ?? '—',
                        'image'       => $fotoWisata,
                        'gallery'     => $wisataGaleri,
                        'lokasi'      => $wisata->lokasi ?? '—',
                        'jarak'       => $jarakStr,
                        'durasi'      => $durasiStr,
                        'benefits'    => $wisata && $wisata->benefit ? (is_array($wisata->benefit) ? $wisata->benefit : array_values(array_filter(array_map('trim', explode(',', $wisata->benefit))))) : [],
                        'cashback'    => ($wisata && $wisata->harga) ? ('Rp ' . number_format($wisata->harga, 0, ',', '.')) : '—',
                    ],
                ];
            });
        }

        // Paginasi tabel status polling
        $paginatedPolls = $this->paginate($polls, $request, $perPage, 'page_polls');

        // Kumpulkan ID riwayat yang memiliki akses publik
        $publicIds = $history->where('public', true)->pluck('id')->values()->all();

        return view('admin.polling.arsip', [
            'polls'     => $paginatedPolls,
            'history'   => $history->values()->all(),
            'publicIds' => $publicIds,
        ]);
    }

    /**
     * Publikasikan Polling Draft menjadi Aktif
     */
    public function publish($id)
    {
        $lock = \Illuminate\Support\Facades\Cache::lock('vonic_polling_publish_lock', 5);
        if (! $lock->get()) {
            return back()->with('error', 'Proses publikasi sedang dilakukan oleh admin lain. Silakan coba lagi.');
        }

        try {
            $poll = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
                $hasActive = PeriodePolling::where('status', 'aktif')->where('id_periode', '!=', $id)->lockForUpdate()->exists();
                if ($hasActive) {
                    return null;
                }

                $target = PeriodePolling::lockForUpdate()->findOrFail($id);
                if ($target->status === 'aktif') {
                    return null;
                }
                $target->status = 'aktif';
                $target->save();
                return $target;
            });

            if (! $poll) {
                return back()->with('error', 'Gagal mempublikasikan: Sudah ada polling lain yang sedang berjalan aktif.');
            }

            \App\Services\AdminActivityLogger::log(
                'Post Polling',
                'Mempublikasikan draft polling "' . $poll->nama_periode . '" menjadi aktif.'
            );

            $users = \App\Models\User::where('role', 'user')->get();
            foreach ($users as $u) {
                \App\Models\Notifikasi::kirim(
                    $u->id_user,
                    'Polling Baru Tersedia',
                    'Polling "' . $poll->nama_periode . '" telah dibuka. Segera berikan suaramu!',
                    '/voting?periode=' . $poll->id_periode
                );
            }

            return back()->with('success', "Polling {$poll->nama_periode} berhasil dipublikasikan dan statusnya kini Aktif!");
        } finally {
            $lock->release();
        }
    }

    /**
     * Batalkan jadwal polling Terjadwal -> kembalikan ke Draft agar tanggal bebas kembali
     */
    public function cancelSchedule($id)
    {
        $poll = PeriodePolling::find($id);
        if (! $poll || ! $poll->bolehBatalkanJadwal()) {
            return redirect()->route('admin.polling.arsip')
                ->with('error', 'Hanya polling berstatus Terjadwal yang dapat dibatalkan jadwalnya.');
        }

        $poll->status = 'draft';
        $poll->save();

        \App\Services\AdminActivityLogger::log(
            'Batalkan Jadwal Polling',
            'Membatalkan jadwal polling "' . $poll->nama_periode . '" dan mengembalikannya ke Draft.'
        );

        return redirect()->route('admin.polling.arsip')
            ->with('success', "Jadwal polling {$poll->nama_periode} berhasil dibatalkan dan dikembalikan ke Draft.");
    }

    /**
     * Hentikan polling aktif (ubah ke selesai) atau hapus permanen jika draft/selesai
     */
    public function destroy($id)
    {
        $poll = PeriodePolling::find($id);

        if (! $poll) {
            return redirect()->route('admin.polling.arsip')
                ->with('info', 'Polling tersebut sudah tidak tersedia atau telah dihapus.');
        }

        if ($poll->bolehAkhiri()) {
            $cfg = is_array($poll->config) ? $poll->config : [];
            $cfg['final_snapshot'] = PollingAktifController::buildFinalSnapshot($poll);
            $cfg['force_finished'] = true;
            $cfg['force_finished_at'] = now('Asia/Jakarta')->toDateTimeString();
            $todayWib = now('Asia/Jakarta')->toDateString();
            if ($poll->tanggal_selesai && $poll->tanggal_selesai > $todayWib) {
                $poll->tanggal_selesai = $todayWib;
            }
            $poll->config = $cfg;
            $poll->status = 'selesai';
            $poll->is_public = false;
            $poll->save();

            \App\Services\AdminActivityLogger::log(
                'Force Finish Polling',
                'Menghentikan paksa polling aktif "' . $poll->nama_periode . '" ke status selesai.'
            );

            return redirect()->route('admin.polling.arsip')
                ->with('success', "Voting {$poll->nama_periode} telah dihentikan (Akhiri Sekarang) dan sisa hari ke depan dibebaskan.");
        }

        if ($poll->bolehBatalkanJadwal()) {
            return redirect()->route('admin.polling.arsip')
                ->with('error', 'Batalkan jadwal polling terlebih dahulu sebelum menghapus.');
        }

        $namaPoll = $poll->nama_periode;
        // Hapus relasi pivot, detail ukuran, partisipasi, lalu polling
        $partisipasiIds = $poll->partisipasi()->pluck('id_vote');
        if ($partisipasiIds->isNotEmpty()) {
            \App\Models\DetailUkuranVote::whereIn('id_vote', $partisipasiIds)->delete();
        }
        $poll->paketWisata()->detach();
        $poll->desainKaos()->detach();
        $poll->partisipasi()->delete();
        $poll->delete();

        \App\Services\AdminActivityLogger::log(
            'Hapus Polling',
            'Menghapus permanen polling "' . $namaPoll . '" dari sistem.'
        );

        return redirect()->route('admin.polling.arsip')
            ->with('success', "Polling {$namaPoll} berhasil dihapus dari sistem.");
    }

    /**
     * Simpan perubahan akses On/Off riwayat polling
     */
    public function updateAccess(Request $request)
    {
        $publicIds = $request->input('public_ids', []);
        if (!is_array($publicIds)) {
            $publicIds = [];
        }
        $publicIds = array_values(array_unique(array_map('intval', $publicIds)));

        $previouslyOnIds = PeriodePolling::where('status', 'selesai')
            ->where('is_public', true)
            ->pluck('id_periode')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Update semua periode_polling berstatus selesai
        PeriodePolling::where('status', 'selesai')->update(['is_public' => 0]);
        if (!empty($publicIds)) {
            PeriodePolling::where('status', 'selesai')
                ->whereIn('id_periode', $publicIds)
                ->update(['is_public' => 1]);
        }

        $newlyTurnedOnIds = array_values(array_diff($publicIds, $previouslyOnIds));
        if (!empty($newlyTurnedOnIds)) {
            $turnedOnPolls = PeriodePolling::where('status', 'selesai')
                ->whereIn('id_periode', $newlyTurnedOnIds)
                ->get();
            $users = \App\Models\User::where('role', 'user')->get();
            foreach ($turnedOnPolls as $poll) {
                foreach ($users as $u) {
                    \App\Models\Notifikasi::kirim(
                        $u->id_user,
                        'Hasil Polling Ditampilkan',
                        'Hasil polling "' . $poll->nama_periode . '" kini dapat dilihat di Beranda & Riwayat.',
                        '/riwayat'
                    );
                }
            }
        }

        \App\Services\AdminActivityLogger::log(
            'Ubah Akses Riwayat',
            'Memperbarui hak akses publik/privat riwayat polling (' . count($publicIds) . ' polling diset publik).'
        );

        return response()->json([
            'success' => true,
            'message' => 'Hak akses publik/privat riwayat berhasil diperbarui.'
        ]);
    }
}
