<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DesainKaos;
use App\Models\GaleriDesainKaos;
use App\Models\GaleriPaketWisata;
use App\Models\PaketWisata;
use App\Models\Partisipasi;
use App\Models\PeriodePolling;
use App\Models\UkuranKaos;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PollingController extends Controller
{
    public function create(Request $request)
    {
        $draftId = null;
        $draftData = null;
        $editStatusTampil = 'Draft';
        $isContentLocked = false;

        if ($request->filled('id')) {
            $draft = PeriodePolling::with(['paketWisata.galeri', 'desainKaos.galeri'])
                ->where('id_periode', $request->query('id'))
                ->first();

            if ($draft && $draft->bolehEditTanggal()) {
                $draftId = $draft->id_periode;
                $editStatusTampil = $draft->status_tampil;
                $isContentLocked = !$draft->bolehEditIsi();
                $cfg = is_array($draft->config) ? $draft->config : [];
                $uidCounter = 10;

                $wisataOptions = $draft->paketWisata->map(function ($w) use (&$uidCounter) {
                    $benefits = !empty($w->benefit) && $w->benefit !== '-'
                        ? array_values(array_filter(array_map('trim', explode(',', $w->benefit))))
                        : [];
                    $galeriPaths = $w->galeri->pluck('foto')->filter()->values()->all();
                    $galeriUrls  = $w->galeri->pluck('foto_url')->filter()->values()->all();
                    if (empty($galeriPaths) && $w->foto) {
                        $galeriPaths = [$w->foto];
                        $galeriUrls  = [$w->foto_url];
                    }
                    $photos = [
                        ['preview' => $galeriUrls[0] ?? ''],
                        ['preview' => $galeriUrls[1] ?? ''],
                        ['preview' => $galeriUrls[2] ?? ''],
                    ];
                    return [
                        'uid'             => ++$uidCounter,
                        'existing_id'     => $w->id_paket,
                        'existing_foto'   => $w->foto,
                        'existing_photos' => $galeriPaths,
                        'memoryId'        => null,
                        'name'            => $w->nama_destinasi ?? '',
                        'label'           => $w->kategori ?? '',
                        'isCustom'        => false,
                        'openDropdown'    => false,
                        'lokasi'          => $w->lokasi ?? '',
                        'provinsi'        => $w->provinsi ?? '',
                        'jarak'           => $w->jarak ?? '',
                        'lama'            => preg_match('/^(\d+)/', (string) ($w->durasi_perjalanan ?? ''), $lm) ? $lm[1] : '',
                        'biaya'           => $w->harga ?? '',
                        'rating'          => $w->rating ?? '',
                        'benefits'        => $benefits,
                        'benefitInput'    => '',
                        'description'     => $w->lokasi ?? '',
                        'tags'            => [],
                        'tagInput'        => '',
                        'photos'          => $photos,
                    ];
                })->values()->all();

                if (empty($wisataOptions)) {
                    $wisataOptions = [[
                        'uid' => ++$uidCounter, 'memoryId' => null, 'name' => '', 'label' => '',
                        'isCustom' => false, 'openDropdown' => false, 'lokasi' => '', 'provinsi' => '',
                        'jarak' => '', 'lama' => '', 'biaya' => '', 'rating' => '', 'dikunjungi' => 0,
                        'benefits' => [], 'benefitInput' => '', 'description' => '', 'tags' => [],
                        'tagInput' => '', 'photos' => [['preview' => ''], ['preview' => ''], ['preview' => '']],
                    ]];
                }

                $kaosOptions = $draft->desainKaos->map(function ($k) use (&$uidCounter) {
                    $galeriPaths = $k->galeri->pluck('foto')->filter()->values()->all();
                    $galeriUrls  = $k->galeri->pluck('foto_url')->filter()->values()->all();
                    if (empty($galeriPaths) && $k->foto) {
                        $galeriPaths = [$k->foto];
                        $galeriUrls  = [$k->foto_url];
                    }
                    return [
                        'uid'             => ++$uidCounter,
                        'existing_id'     => $k->id_kaos,
                        'existing_foto'   => $k->foto,
                        'existing_photos' => $galeriPaths,
                        'name'            => $k->nama_desain ?? '',
                        'photos'          => [
                            ['preview' => $galeriUrls[0] ?? ''],
                            ['preview' => $galeriUrls[1] ?? ''],
                            ['preview' => $galeriUrls[2] ?? ''],
                        ],
                    ];
                })->values()->all();

                if (empty($kaosOptions)) {
                    $kaosOptions = [[
                        'uid' => ++$uidCounter, 'name' => '',
                        'photos' => [['preview' => ''], ['preview' => ''], ['preview' => '']],
                    ]];
                }

                $defaultChart = [
                    'XS' => ['chest' => '', 'length' => ''], 'S' => ['chest' => '', 'length' => ''],
                    'M' => ['chest' => '', 'length' => ''], 'L' => ['chest' => '', 'length' => ''],
                    'XL' => ['chest' => '', 'length' => ''], 'XXL' => ['chest' => '', 'length' => ''],
                    '3XL' => ['chest' => '', 'length' => ''],
                ];

                $chartImgPath = $cfg['kaos']['chart_image'] ?? '';
                $chartImgPreview = $chartImgPath
                    ? (str_starts_with($chartImgPath, 'http') || str_starts_with($chartImgPath, '/') ? $chartImgPath : url('storage/' . $chartImgPath))
                    : '';

                $draftData = [
                    'identity' => [
                        'title'       => $draft->nama_periode ?? '',
                        'description' => $cfg['description'] ?? '',
                        'start'       => [
                            'time' => $cfg['start_time'] ?? '00:00',
                            'date' => $draft->tanggal_mulai ? date('Y-m-d', strtotime($draft->tanggal_mulai)) : '',
                        ],
                        'end'         => [
                            'time' => $cfg['end_time'] ?? '00:00',
                            'date' => $draft->tanggal_selesai ? date('Y-m-d', strtotime($draft->tanggal_selesai)) : '',
                        ],
                    ],
                    'peserta' => [
                        'question'    => $cfg['peserta']['question'] ?? '',
                        'description' => $cfg['peserta']['description'] ?? '',
                        'options'     => !empty($cfg['peserta']['options']) ? $cfg['peserta']['options'] : [
                            ['uid' => 1, 'label' => ''],
                        ],
                    ],
                    'wisata' => [
                        'question'    => $cfg['wisata']['question'] ?? '',
                        'description' => $cfg['wisata']['description'] ?? '',
                        'options'     => $wisataOptions,
                    ],
                    'kaos' => [
                        'question'               => $cfg['kaos']['question'] ?? '',
                        'description'            => $cfg['kaos']['description'] ?? '',
                        'chart_mode'             => $cfg['kaos']['chart_mode'] ?? 'manual',
                        'chart_image'            => $chartImgPath,
                        'chart_image_preview'    => $chartImgPreview,
                        'allow_custom_user_size' => (bool) ($cfg['kaos']['allow_custom_user_size'] ?? false),
                        'sizes'                  => $cfg['kaos']['sizes'] ?? [],
                        'chart'                  => array_merge($defaultChart, $cfg['kaos']['chart'] ?? []),
                        'options'                => $kaosOptions,
                    ],
                ];
            }
        }

        $todayWib = now('Asia/Jakarta')->toDateString();
        $occupiedRanges = PeriodePolling::where('status', 'aktif')
            ->where('tanggal_selesai', '>=', $todayWib)
            ->when($draftId, fn ($q) => $q->where('id_periode', '!=', $draftId))
            ->orderBy('tanggal_mulai')
            ->get(['id_periode', 'nama_periode', 'tanggal_mulai', 'tanggal_selesai'])
            ->map(fn ($p) => [
                'id'    => $p->id_periode,
                'title' => $p->nama_periode,
                'from'  => date('Y-m-d', strtotime($p->tanggal_mulai)),
                'to'    => date('Y-m-d', strtotime($p->tanggal_selesai)),
            ])
            ->values()
            ->all();

        return view('admin.polling.create', compact(
            'draftId',
            'draftData',
            'editStatusTampil',
            'isContentLocked',
            'occupiedRanges'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'payload'  => ['required', 'json'],
            'action'   => ['required', 'in:draft,publish'],
            'draft_id' => ['nullable', 'integer'],
        ]);

        $publish = $request->action === 'publish';
        $data = json_decode($request->payload, true);

        if (!is_array($data)) {
            return back()->with('error', 'Data formulir tidak valid. Silakan coba lagi.');
        }

        $failResponse = function (string $msg, array $errs = [], int $code = 422) use ($request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors'  => $errs ?: ['form' => [$msg]],
                ], $code);
            }
            return back()->withErrors($errs ?: ['form' => $msg])->with('error', $msg);
        };

        $draftId = $request->input('draft_id');
        $existingPolling = $draftId ? PeriodePolling::find($draftId) : null;

        if ($existingPolling && $existingPolling->status_tampil === 'Selesai') {
            return $failResponse('Polling sudah selesai dan tidak dapat diubah lagi.', [], 422);
        }

        // Khusus polling Aktif: hanya boleh memperpanjang tanggal selesai & jam selesai (isi dikunci)
        if ($existingPolling && $existingPolling->status_tampil === 'Aktif') {
            if (!$publish) {
                return $failResponse('Polling yang sedang berjalan aktif tidak dapat disimpan sebagai draft.', [], 422);
            }
            $endDate = $data['identity']['end']['date'] ?? null;
            $endTime = $data['identity']['end']['time'] ?? '23:59';
            if (!$endDate) {
                return $failResponse('Tanggal selesai polling wajib diisi.', ['identity.end.date' => ['Tanggal selesai polling wajib diisi.']]);
            }
            try {
                $nowWib  = now('Asia/Jakarta');
                $endDt   = Carbon::parse($endDate . ' ' . $endTime, 'Asia/Jakarta');
                $startDt = $existingPolling->getStartAt();
                if ($endDt->lte($nowWib)) {
                    return $failResponse('Waktu selesai (' . $endDt->format('d/m/Y H:i') . ' WIB) harus lebih lambat dari waktu saat ini.', ['identity.end.date' => ['Waktu selesai harus di masa depan.']]);
                }
                if ($endDt->lte($startDt)) {
                    return $failResponse('Waktu selesai harus lebih lambat dari waktu mulai polling.', ['identity.end.date' => ['Waktu selesai harus lebih lambat dari waktu mulai.']]);
                }
            } catch (\Exception $e) {
                return $failResponse('Format tanggal atau jam selesai tidak valid.', ['identity.end.date' => ['Format tanggal atau jam selesai tidak valid.']]);
            }

            $publishLock = \Illuminate\Support\Facades\Cache::lock('vonic_polling_publish_lock', 5);
            if (! $publishLock->get()) {
                return $failResponse('Proses penyimpanan sedang dilakukan oleh admin lain. Silakan coba lagi.', [], 409);
            }

            try {
                DB::beginTransaction();
                $periode = PeriodePolling::where('id_periode', $existingPolling->id_periode)->lockForUpdate()->first();
                if (!$periode || !$periode->bolehEditTanggal() || $periode->status_tampil !== 'Aktif') {
                    DB::rollBack();
                    return $failResponse('Status polling telah berubah dan tidak dapat diperpanjang lagi.', [], 422);
                }
                $startStr = date('Y-m-d', strtotime($periode->tanggal_mulai));
                $conflict = PeriodePolling::where('status', 'aktif')
                    ->where('id_periode', '!=', $periode->id_periode)
                    ->where('tanggal_mulai', '<=', $endDate)
                    ->where('tanggal_selesai', '>=', $startStr)
                    ->lockForUpdate()
                    ->first();
                if ($conflict) {
                    DB::rollBack();
                    $cStart = date('d/m/Y', strtotime($conflict->tanggal_mulai));
                    $cEnd   = date('d/m/Y', strtotime($conflict->tanggal_selesai));
                    return $failResponse("Tanggal selesai bertabrakan dengan jadwal polling \"{$conflict->nama_periode}\" ({$cStart} - {$cEnd}).", ['identity.end.date' => ['Tanggal bertabrakan dengan jadwal lain.']], 409);
                }

                $cfg = is_array($periode->config) ? $periode->config : [];
                $cfg['end_time'] = $endTime;
                $periode->tanggal_selesai = $endDate;
                $periode->config = $cfg;
                $periode->save();
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return $failResponse('Gagal memperpanjang jadwal polling: ' . $e->getMessage(), [], 500);
            } finally {
                $publishLock->release();
            }

            \App\Services\AdminActivityLogger::log(
                'Perpanjang Jadwal Polling',
                'Memperpanjang batas waktu polling aktif "' . $periode->nama_periode . '" hingga ' . date('d/m/Y', strtotime($endDate)) . ' ' . $endTime . ' WIB.'
            );

            $okMsg = 'Batas waktu polling "' . $periode->nama_periode . '" berhasil diperpanjang!';
            if ($request->expectsJson() || $request->ajax()) {
                session()->flash('success', $okMsg);
                return response()->json(['success' => true, 'redirect' => route('admin.polling.aktif')]);
            }
            return redirect()->route('admin.polling.aktif')->with('success', $okMsg);
        }

        // Bersihkan opsi kosong agar tidak memicu validasi palsu
        if (isset($data['peserta']['options']) && is_array($data['peserta']['options'])) {
            $data['peserta']['options'] = array_values(array_filter(
                $data['peserta']['options'],
                fn ($o) => trim((string) ($o['label'] ?? '')) !== ''
            ));
        }
        if (isset($data['wisata']['options']) && is_array($data['wisata']['options'])) {
            $data['wisata']['options'] = array_values(array_filter(
                $data['wisata']['options'],
                fn ($o) => trim((string) ($o['name'] ?? '')) !== ''
            ));
            foreach ($data['wisata']['options'] as &$wOpt) {
                if (isset($wOpt['jarak']) && $wOpt['jarak'] === '') {
                    $wOpt['jarak'] = null;
                }
                if (isset($wOpt['biaya']) && $wOpt['biaya'] === '') {
                    $wOpt['biaya'] = null;
                }
            }
            unset($wOpt);
        }
        if (isset($data['kaos']['options']) && is_array($data['kaos']['options'])) {
            $data['kaos']['options'] = array_values(array_filter(
                $data['kaos']['options'],
                fn ($o) => trim((string) ($o['name'] ?? '')) !== ''
            ));
        }

        $nowWib = now('Asia/Jakarta');

        $rules = [
            'identity.title'       => 'required|string|max:100',
            'identity.description' => 'nullable|string|max:300',
            'identity.start.date'  => 'nullable|date',
            'identity.end.date'    => 'nullable|date|after_or_equal:identity.start.date',
            'peserta.question'     => 'nullable|string|max:150',
            'peserta.description'  => 'nullable|string|max:250',
            'wisata.question'      => 'nullable|string|max:150',
            'wisata.description'   => 'nullable|string|max:250',
            'kaos.question'        => 'nullable|string|max:150',
            'kaos.description'     => 'nullable|string|max:250',
        ];

        $messages = [
            'identity.title.required'          => 'Judul kegiatan voting wajib diisi.',
            'identity.title.max'               => 'Judul kegiatan maksimal 100 karakter.',
            'identity.description.max'         => 'Deskripsi kegiatan maksimal 300 karakter.',
            'identity.end.date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'identity.start.date.required'     => 'Tanggal mulai voting wajib diisi.',
            'identity.end.date.required'       => 'Tanggal selesai voting wajib diisi.',
            'peserta.options.min'              => 'Minimal 1 opsi rombongan peserta wajib diisi.',
            'wisata.options.min'               => 'Minimal 1 opsi destinasi wisata wajib diisi.',
            'kaos.options.min'                 => 'Minimal 1 opsi desain kaos wajib diisi.',
            'kaos.sizes.required'              => 'Pilih minimal 1 ukuran kaos yang disediakan.',
            'kaos.sizes.min'                   => 'Pilih minimal 1 ukuran kaos yang disediakan.',
        ];

        if ($publish) {
            $rules = array_merge($rules, [
                'identity.start.date'      => 'required|date',
                'identity.end.date'        => 'required|date|after_or_equal:identity.start.date',
                'peserta.question'         => 'required|string|max:150',
                'peserta.options'          => 'required|array|min:1|max:5',
                'peserta.options.*.label'  => 'required|string|max:80',
                'wisata.question'          => 'required|string|max:150',
                'wisata.options'           => 'required|array|min:1',
                'wisata.options.*.name'    => 'required|string|max:100',
                'wisata.options.*.label'   => 'required|string|max:60',
                'wisata.options.*.lokasi'  => 'required|string|max:200',
                'wisata.options.*.provinsi'=> 'required|string|max:100',
                'wisata.options.*.jarak'   => ['required', 'string', 'max:30', 'regex:/^\s*\d+(?:[.,]\d{1,2})?\s*(?:km|kilometer|m|meter)?\s*$/i'],
                'wisata.options.*.lama'    => 'required|integer|min:1|max:365',
                'wisata.options.*.biaya'   => 'required|integer|min:0|max:100000000',
                'wisata.options.*.benefits'=> 'required|array|min:1|max:10',
                'kaos.question'            => 'required|string|max:150',
                'kaos.sizes'               => 'required|array|min:1',
                'kaos.options'             => 'required|array|min:1',
                'kaos.options.*.name'      => 'required|string|max:100',
            ]);
            $messages = array_merge($messages, [
                'peserta.question.required'           => 'Pertanyaan Kategori 1 (Peserta) wajib diisi.',
                'wisata.question.required'            => 'Pertanyaan Kategori 2 (Tempat Wisata) wajib diisi.',
                'wisata.options.*.name.required'      => 'Nama destinasi wisata wajib diisi pada semua opsi.',
                'wisata.options.*.label.required'     => 'Kategori wisata wajib dipilih pada semua opsi.',
                'wisata.options.*.lokasi.required'    => 'Alamat tempat wisata wajib diisi pada semua opsi.',
                'wisata.options.*.provinsi.required'  => 'Provinsi tempat wisata wajib dipilih pada semua opsi.',
                'wisata.options.*.jarak.required'     => 'Jarak tempat wisata wajib diisi pada semua opsi.',
                'wisata.options.*.jarak.regex'        => 'Format Jarak wajib berupa angka dan satuan m/meter atau km/kilometer (contoh: 120 Km atau 500 m).',
                'wisata.options.*.jarak.max'          => 'Jarak tempat wisata maksimal 30 karakter.',
                'wisata.options.*.lama.required'      => 'Lama perjalanan (Hari) wajib diisi pada semua opsi.',
                'wisata.options.*.lama.integer'       => 'Lama perjalanan wajib berupa angka bulat (Hari).',
                'wisata.options.*.lama.min'           => 'Lama perjalanan minimal 1 Hari.',
                'wisata.options.*.lama.max'           => 'Lama perjalanan maksimal 365 Hari.',
                'wisata.options.*.biaya.required'     => 'Cashback (Rp) wajib diisi pada semua opsi.',
                'wisata.options.*.biaya.integer'      => 'Cashback (Rp) harus berupa angka bulat tanpa desimal.',
                'wisata.options.*.biaya.max'          => 'Cashback (Rp) maksimal Rp 100.000.000 pada setiap opsi.',
                'wisata.options.*.benefits.required'  => 'Minimal 1 fasilitas peserta wajib ditambahkan pada setiap opsi tempat wisata.',
                'wisata.options.*.benefits.min'       => 'Minimal 1 fasilitas peserta wajib ditambahkan pada setiap opsi tempat wisata.',
                'kaos.question.required'              => 'Pertanyaan Kategori 3 (Desain Kaos) wajib diisi.',
                'kaos.options.*.name.required'        => 'Nama desain kaos wajib diisi pada semua opsi.',
            ]);
        }

        $validator = Validator::make($data, $rules, $messages);
        if ($validator->fails()) {
            return $failResponse($validator->errors()->first(), $validator->errors()->toArray());
        }

        // Validasi ukuran file foto maksimal 2 MB (2048 KB) dan format JPG/JPEG/PNG/WEBP
        foreach ($request->allFiles() as $fieldKey => $fileItem) {
            $labelLokasi = 'Foto';
            if ($fieldKey === 'kaos_chart_image') {
                $labelLokasi = 'Gambar Size Chart';
            } elseif (str_starts_with($fieldKey, 'wisata_image_')) {
                $labelLokasi = 'Foto Tempat Wisata';
            } elseif (str_starts_with($fieldKey, 'kaos_image_')) {
                $labelLokasi = 'Foto Desain Kaos';
            }

            $files = is_array($fileItem) ? $fileItem : [$fileItem];
            foreach ($files as $uploadedFile) {
                if (! $uploadedFile) continue;
                $fileName = $uploadedFile->getClientOriginalName();
                if ($uploadedFile->getSize() > 2 * 1024 * 1024) {
                    $msg = "{$labelLokasi} (\"{$fileName}\") melebihi batas maksimal 2 MB.";
                    return $failResponse($msg, [$fieldKey => [$msg]]);
                }
                if (!in_array(strtolower($uploadedFile->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $msg = "{$labelLokasi} (\"{$fileName}\"): Format foto wajib JPG, JPEG, PNG, atau WEBP.";
                    return $failResponse($msg, [$fieldKey => [$msg]]);
                }
            }
        }

        // Validasi kelengkapan foto wajib saat publish
        if ($publish) {
            $hasChartImg = $request->hasFile('kaos_chart_image') || !empty($data['kaos']['chart_image']);
            if (!$hasChartImg) {
                return $failResponse('Gambar panduan ukuran (Size Chart) wajib diunggah.', ['kaos_chart_image' => ['Gambar panduan ukuran (Size Chart) wajib diunggah.']]);
            }

            foreach ($data['wisata']['options'] ?? [] as $idx => $w) {
                $uid = $w['uid'] ?? '';
                $hasPhoto = !empty($w['existing_foto']) || !empty($w['existing_photos']);
                for ($f = 0; $f < 3; $f++) {
                    if ($request->hasFile('wisata_image_' . $uid . '_' . $f)) {
                        $hasPhoto = true;
                        break;
                    }
                }
                if (!$hasPhoto) {
                    $msg = 'Destinasi wisata "' . ($w['name'] ?? ('#' . ($idx + 1))) . '" wajib memiliki minimal 1 foto.';
                    return $failResponse($msg, ['wisata' => [$msg]]);
                }
            }

            foreach ($data['kaos']['options'] ?? [] as $idx => $k) {
                $uid = $k['uid'] ?? '';
                $hasPhoto = !empty($k['existing_foto']) || !empty($k['existing_photos']) || $request->hasFile('kaos_image_' . $uid);
                for ($f = 0; $f < 3; $f++) {
                    if ($request->hasFile('kaos_image_' . $uid . '_' . $f)) {
                        $hasPhoto = true;
                        break;
                    }
                }
                if (!$hasPhoto) {
                    $msg = 'Desain kaos "' . ($k['name'] ?? ('#' . ($idx + 1))) . '" wajib memiliki minimal 1 foto.';
                    return $failResponse($msg, ['kaos' => [$msg]]);
                }
            }
        }

        // Validasi gabungan tanggal & jam (sistem kalender terjadwal)
        $nowWib    = now('Asia/Jakarta');
        $todayWib  = $nowWib->toDateString();
        $startDate = $data['identity']['start']['date'] ?? null;
        $endDate   = $data['identity']['end']['date'] ?? null;
        $startTime = $data['identity']['start']['time'] ?? '00:00';
        $endTime   = $data['identity']['end']['time'] ?? '23:59';

        if ($startDate && $endDate) {
            try {
                $startDt = Carbon::parse($startDate . ' ' . $startTime, 'Asia/Jakarta');
                $endDt   = Carbon::parse($endDate   . ' ' . $endTime,   'Asia/Jakarta');

                if ($publish && $startDate < $todayWib) {
                    $errMsg = 'Tanggal mulai (' . date('d/m/Y', strtotime($startDate)) . ') tidak boleh berada di masa lalu.';
                    return $failResponse($errMsg, ['identity.start.date' => [$errMsg]]);
                }

                if ($publish && $endDt->lte($nowWib)) {
                    $errMsg = 'Waktu selesai (' . $endDt->format('d/m/Y H:i') . ' WIB) sudah terlewat. Waktu selesai harus di masa depan.';
                    return $failResponse($errMsg, ['identity.end.date' => [$errMsg]]);
                }

                if ($endDt->lte($startDt)) {
                    $errMsg = 'Waktu selesai polling harus lebih lambat dari waktu mulai polling.';
                    return $failResponse($errMsg, ['identity.end.date' => [$errMsg]]);
                }
            } catch (\Exception $e) {
                $errMsg = 'Format tanggal atau waktu polling tidak valid.';
                return $failResponse($errMsg, ['identity.end.date' => [$errMsg]]);
            }
        }

        $status = $publish ? 'aktif' : 'draft';

        $publishLock = null;
        if ($publish) {
            $publishLock = \Illuminate\Support\Facades\Cache::lock('vonic_polling_publish_lock', 5);
            if (! $publishLock->get()) {
                return $failResponse('Proses publikasi polling sedang dilakukan oleh admin lain. Silakan coba lagi.', [], 409);
            }
        }

        try {
            DB::beginTransaction();

            $periode = $draftId
                ? PeriodePolling::where('id_periode', $draftId)->lockForUpdate()->first()
                : null;

            if ($periode && !$periode->bolehEditIsi()) {
                DB::rollBack();
                return $failResponse('Polling sudah berjalan, opsi tidak bisa diubah lagi.', [], 422);
            }

            if ($publish) {
                $conflict = PeriodePolling::where('status', 'aktif')
                    ->when($periode, fn ($q) => $q->where('id_periode', '!=', $periode->id_periode))
                    ->where('tanggal_mulai', '<=', $endDate)
                    ->where('tanggal_selesai', '>=', $startDate)
                    ->lockForUpdate()
                    ->first();

                if ($conflict) {
                    DB::rollBack();
                    $cStart = date('d/m/Y', strtotime($conflict->tanggal_mulai));
                    $cEnd   = date('d/m/Y', strtotime($conflict->tanggal_selesai));
                    return $failResponse("Tanggal yang dipilih bertabrakan dengan polling \"{$conflict->nama_periode}\" ({$cStart} - {$cEnd}). Pilih tanggal lain.", ['identity.start.date' => ['Tanggal bertabrakan dengan jadwal lain.']], 409);
                }
            }
            $chartImagePath = $data['kaos']['chart_image'] ?? null;
            if ($request->hasFile('kaos_chart_image')) {
                $chartImagePath = $request->file('kaos_chart_image')->store('polling/kaos', 'public');
            }

            $configuredSizes = array_values(array_filter(array_map(
                fn ($s) => trim((string) $s),
                $data['kaos']['sizes'] ?? []
            )));

            foreach ($configuredSizes as $kodeUkuran) {
                UkuranKaos::firstOrCreate(['kode_ukuran' => $kodeUkuran]);
            }

            $pollingConfig = [
                'description' => $data['identity']['description'] ?? '',
                'start_time'  => $startTime,
                'end_time'    => $endTime,
                'peserta'     => [
                    'question'    => $data['peserta']['question'] ?? '',
                    'description' => $data['peserta']['description'] ?? '',
                    'options'     => array_values(array_map(fn ($o) => [
                        'uid'   => $o['uid'] ?? null,
                        'label' => trim((string) ($o['label'] ?? '')),
                    ], $data['peserta']['options'] ?? [])),
                ],
                'wisata'      => [
                    'question'    => $data['wisata']['question'] ?? '',
                    'description' => $data['wisata']['description'] ?? '',
                ],
                'kaos'        => [
                    'question'               => $data['kaos']['question'] ?? '',
                    'description'            => $data['kaos']['description'] ?? '',
                    'chart_mode'             => $data['kaos']['chart_mode'] ?? 'manual',
                    'chart_image'            => $chartImagePath,
                    'allow_custom_user_size' => (bool) ($data['kaos']['allow_custom_user_size'] ?? false),
                    'sizes'                  => $configuredSizes,
                    'chart'                  => $data['kaos']['chart'] ?? [],
                ],
            ];

            if ($periode) {
                $periode->update([
                    'nama_periode'    => $data['identity']['title'],
                    'tanggal_mulai'   => $startDate ?: now()->toDateString(),
                    'tanggal_selesai' => $endDate ?: now()->addDays(7)->toDateString(),
                    'status'          => $status,
                    'config'          => $pollingConfig,
                ]);
                // Lepas relasi lama untuk disinkronkan ulang dengan data terbaru
                $periode->paketWisata()->detach();
                $periode->desainKaos()->detach();
            } else {
                $periode = PeriodePolling::create([
                    'nama_periode'    => $data['identity']['title'],
                    'tanggal_mulai'   => $startDate ?: now()->toDateString(),
                    'tanggal_selesai' => $endDate ?: now()->addDays(7)->toDateString(),
                    'status'          => $status,
                    'mode_kelompok'   => 'dipisah',
                    'config'          => $pollingConfig,
                    'created_by'      => Auth::id(),
                ]);
            }

            // 2. Simpan Paket Wisata + semua foto galeri (maks 3) & attach ke pivot
            foreach ($data['wisata']['options'] ?? [] as $w) {
                $existingPhotos = is_array($w['existing_photos'] ?? null) ? $w['existing_photos'] : [];
                $fotoPaths = [];
                for ($f = 0; $f < 3; $f++) {
                    $key = 'wisata_image_' . ($w['uid'] ?? '') . '_' . $f;
                    if ($request->hasFile($key)) {
                        $fotoPaths[] = $request->file($key)->store('polling/wisata', 'public');
                    } elseif (!empty($existingPhotos[$f])) {
                        $fotoPaths[] = $existingPhotos[$f];
                    }
                }
                if (empty($fotoPaths) && !empty($w['existing_foto'])) {
                    $fotoPaths[] = $w['existing_foto'];
                }
                $fotoMain = count($fotoPaths) > 0 ? $fotoPaths[0] : null;

                $rawJarak = trim((string) ($w['jarak'] ?? ''));
                $normalizedJarak = null;
                if ($rawJarak !== '') {
                    if (preg_match('/^\s*(\d+(?:[.,]\d{1,2})?)\s*(km|kilometer|m|meter)?\s*$/i', $rawJarak, $jm)) {
                        $unit = strtolower($jm[2] ?? 'km');
                        $unitLabel = ($unit === 'm' || $unit === 'meter') ? 'm' : 'Km';
                        $normalizedJarak = str_replace(',', '.', $jm[1]) . ' ' . $unitLabel;
                    } else {
                        $normalizedJarak = $rawJarak;
                    }
                }

                $paket = PaketWisata::create([
                    'nama_destinasi'    => $w['name'] ?? 'Destinasi Wisata',
                    'kategori'          => !empty($w['label']) ? trim((string) $w['label']) : null,
                    'lokasi'            => $w['lokasi'] ?? 'Indonesia',
                    'provinsi'          => !empty($w['provinsi']) ? trim((string) $w['provinsi']) : null,
                    'jarak'             => $normalizedJarak,
                    'durasi_perjalanan' => isset($w['lama']) && $w['lama'] !== '' ? ((int) preg_replace('/\D/', '', (string) $w['lama'])) . ' Hari' : null,
                    'benefit'           => is_array($w['benefits'] ?? null) ? implode(', ', $w['benefits']) : ($w['benefits'] ?? '-'),
                    'harga'             => isset($w['biaya']) && $w['biaya'] !== '' ? min(100000000, max(0, (int) preg_replace('/\D/', '', (string) $w['biaya']))) : 0,
                    'foto'              => $fotoMain,
                ]);

                foreach ($fotoPaths as $path) {
                    GaleriPaketWisata::create([
                        'id_paket' => $paket->id_paket,
                        'foto'     => $path,
                    ]);
                }

                $periode->paketWisata()->attach($paket->id_paket);
            }

            // 3. Simpan Desain Kaos + semua foto galeri (maks 3) & attach ke pivot
            foreach ($data['kaos']['options'] ?? [] as $i => $k) {
                $existingPhotos = is_array($k['existing_photos'] ?? null) ? $k['existing_photos'] : [];
                $fotoPaths = [];
                for ($f = 0; $f < 3; $f++) {
                    $key = 'kaos_image_' . ($k['uid'] ?? '') . '_' . $f;
                    if ($request->hasFile($key)) {
                        $fotoPaths[] = $request->file($key)->store('polling/kaos', 'public');
                    } elseif (!empty($existingPhotos[$f])) {
                        $fotoPaths[] = $existingPhotos[$f];
                    }
                }
                if (empty($fotoPaths) && $request->hasFile('kaos_image_' . ($k['uid'] ?? ''))) {
                    $fotoPaths[] = $request->file('kaos_image_' . $k['uid'])->store('polling/kaos', 'public');
                }
                if (empty($fotoPaths) && !empty($k['existing_foto'])) {
                    $fotoPaths[] = $k['existing_foto'];
                }
                $fotoMain = count($fotoPaths) > 0 ? $fotoPaths[0] : null;

                $kaos = DesainKaos::create([
                    'nama_desain' => $k['name'] ?? 'Desain Kaos',
                    'foto'        => $fotoMain,
                ]);

                foreach ($fotoPaths as $path) {
                    GaleriDesainKaos::create([
                        'id_kaos' => $kaos->id_kaos,
                        'foto'    => $path,
                    ]);
                }

                $periode->desainKaos()->attach($kaos->id_kaos);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return $failResponse('Gagal menyimpan polling: ' . $e->getMessage(), [], 500);
        } finally {
            if ($publishLock) {
                $publishLock->release();
            }
        }

        if ($publish) {
            $isActiveNow = $periode->status_tampil === 'Aktif';
            \App\Services\AdminActivityLogger::log(
                $isActiveNow ? 'Post Polling' : 'Jadwalkan Polling',
                ($isActiveNow ? 'Mempublikasikan polling aktif "' : 'Menjadwalkan polling "') . $periode->nama_periode . '" (' . date('d/m/Y', strtotime($periode->tanggal_mulai)) . ' - ' . date('d/m/Y', strtotime($periode->tanggal_selesai)) . ').'
            );

            $users = \App\Models\User::where('role', 'user')->get();
            foreach ($users as $u) {
                \App\Models\Notifikasi::kirim(
                    $u->id_user,
                    $isActiveNow ? 'Polling Baru Tersedia' : 'Jadwal Polling Baru',
                    $isActiveNow
                        ? 'Polling "' . $periode->nama_periode . '" telah dibuka. Segera berikan suaramu!'
                        : 'Polling "' . $periode->nama_periode . '" dijadwalkan mulai ' . date('d/m/Y', strtotime($periode->tanggal_mulai)) . '.',
                    $isActiveNow ? '/voting?periode=' . $periode->id_periode : '/home'
                );
            }

            $isUpdatePublished = $existingPolling && $existingPolling->status_tampil === 'Terjadwal';
            $successMsg = $isUpdatePublished
                ? 'Perubahan polling "' . $periode->nama_periode . '" berhasil disimpan!'
                : ($isActiveNow
                    ? 'Polling berhasil dijadwalkan & langsung aktif untuk seluruh user!'
                    : 'Polling berhasil dijadwalkan untuk tanggal ' . date('d/m/Y', strtotime($periode->tanggal_mulai)) . '!');
            $redirectRoute = $isActiveNow ? route('admin.polling.aktif') : route('admin.polling.arsip');

            if ($request->expectsJson() || $request->ajax()) {
                session()->flash('success', $successMsg);
                return response()->json(['success' => true, 'redirect' => $redirectRoute]);
            }

            return redirect($redirectRoute)->with('success', $successMsg);
        }

        \App\Services\AdminActivityLogger::log(
            'Simpan Draft Polling',
            'Menyimpan draft polling "' . $periode->nama_periode . '".'
        );

        $draftMsg = 'Draft polling berhasil disimpan!';
        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $draftMsg);
            return response()->json(['success' => true, 'redirect' => route('admin.polling.arsip')]);
        }

        return redirect()->route('admin.polling.arsip')->with('success', $draftMsg);
    }

    public function destroyPaketWisata($id)
    {
        $paket = PaketWisata::find($id);
        if (! $paket) {
            return response()->json([
                'success' => false,
                'message' => 'Paket wisata tidak ditemukan.',
            ], 404);
        }

        if (Partisipasi::where('id_paket', $id)->exists() || $paket->periodePolling()->exists()) {
            $paket->update(['hidden_from_library' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Riwayat paket wisata berhasil dihapus dari daftar pilihan.',
            ]);
        }

        $paket->galeri()->delete();
        $paket->delete();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat paket wisata berhasil dihapus.',
        ]);
    }
}
