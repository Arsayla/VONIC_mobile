<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partisipasi;
use App\Models\PeriodePolling;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PollingAktifController extends Controller
{
    private static function splitDosenTendik($items): array
    {
        $dosen = 0;
        $tendik = 0;
        foreach ($items as $pt) {
            $kat = strtolower((string) ($pt->user?->kategori ?? ''));
            $pek = strtolower((string) ($pt->user?->pekerjaan ?? ''));
            $isTendik = ($kat === 'tendik')
                || str_contains($kat, 'tendik')
                || str_contains($pek, 'tendik')
                || str_contains($pek, 'kependidikan')
                || str_contains($pek, 'tenaga didik');
            if ($isTendik) {
                $tendik++;
            } else {
                $dosen++;
            }
        }
        return ['dosen' => $dosen, 'tendik' => $tendik, 'total' => $dosen + $tendik];
    }

    private static function countActiveSivitas(int $minReceived = 0): int
    {
        $q = \App\Models\User::where('role', 'user');
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'status')) {
            $q->where('status', 'aktif');
        }
        return max($minReceived, $q->count());
    }

    private static function buildKaosItems($pt): array
    {
        $details = $pt->detailUkuran ?? collect();
        if ($details->isNotEmpty()) {
            return $details->map(fn ($d) => [
                'penerima' => 'Peserta',
                'size'     => $d->ukuranKaos->kode_ukuran ?? '—',
                'jumlah'   => max(1, (int) ($d->jumlah ?? 1)),
            ])->values()->all();
        }
        $kode = $pt->ukuranKaos->kode_ukuran ?? null;
        return $kode ? [['penerima' => 'Peserta', 'size' => $kode, 'jumlah' => 1]] : [];
    }

    private static function buildRekapKaos($partisipasi, array $cfg): array
    {
        $rekap = [];
        foreach (($cfg['kaos']['sizes'] ?? []) as $sz) {
            $kode = trim((string) $sz);
            if ($kode !== '') {
                $rekap[$kode] = 0;
            }
        }
        foreach ($partisipasi as $pt) {
            foreach (self::buildKaosItems($pt) as $item) {
                $kode = $item['size'];
                if ($kode && $kode !== '—') {
                    $rekap[$kode] = ($rekap[$kode] ?? 0) + (int) $item['jumlah'];
                }
            }
        }
        return $rekap;
    }

    public function index(Request $request)
    {
        // Cari polling yang sedang berstatus 'aktif' dari database nyata
        $periodeAktif = PeriodePolling::with(['paketWisata', 'desainKaos', 'partisipasi.user', 'partisipasi.paketWisata', 'partisipasi.desainKaos', 'partisipasi.ukuranKaos', 'partisipasi.detailUkuran.ukuranKaos'])
            ->where('status', 'aktif')
            ->orderByDesc('id_periode')
            ->first();

        // Jika tidak ada polling aktif di database
        if (! $periodeAktif) {
            return view('admin.polling.aktif', [
                'title'      => 'Belum Ada Polling Aktif',
                'subtitle'   => 'Saat ini belum ada sesi pemungutan suara yang sedang berlangsung.',
                'countdown'  => ['days' => 0, 'hours' => 0, 'minutes' => 0],
                'deadline'   => ['-', '-'],
                'totalVote'  => ['percent' => 0, 'received' => 0, 'pending' => 0],
                'categories' => [],
                'kategori'   => 'semua',
                'activities' => new LengthAwarePaginator(collect(), 0, 10, 1, ['path' => $request->url()]),
                'rekapKaos'        => [],
                'totalKaos'        => 0,
                'hasActivePolling' => false,
                'canAnnounce'      => false,
            ]);
        }

        // Hitung Countdown
        $cfg = is_array($periodeAktif->config) ? $periodeAktif->config : [];
        $endTime = $cfg['end_time'] ?? '23:59';
        $endDate = \Carbon\Carbon::parse($periodeAktif->tanggal_selesai . ' ' . $endTime);
        if (strlen((string) $endTime) === 5) {
            $endDate->endOfMinute();
        }

        if (now()->gte($endDate)) {
            $countdown = ['days' => 0, 'hours' => 0, 'minutes' => 0];
        } else {
            $diff = now()->diff($endDate);
            $countdown = [
                'days'    => max(0, $diff->days),
                'hours'   => max(0, $diff->h),
                'minutes' => max(0, $diff->i),
            ];
        }

        $deadline = [
            $endDate->translatedFormat('l'),
            $endDate->translatedFormat('d M Y, H.i') . ' WIB',
        ];

        // Partisipasi (hanya hitung user aktif yang masih terdaftar)
        $partisipasi = $periodeAktif->partisipasi->filter(fn($pt) => $pt->user !== null)->values();
        $totalReceived = $partisipasi->count();
        $totalSivitas = self::countActiveSivitas($totalReceived);
        $percent = $totalSivitas > 0 ? round(($totalReceived / $totalSivitas) * 100) : 0;
        $totalVote = [
            'percent'  => $percent,
            'received' => $totalReceived,
            'pending'  => max(0, $totalSivitas - $totalReceived),
        ];

        // Hitung suara per kategori (termasuk pembagian Dosen & Tendik nyata)
        $wisataCounts = $partisipasi->groupBy('id_paket');
        $wisataOptions = $periodeAktif->paketWisata->map(function ($p) use ($wisataCounts) {
            $split = self::splitDosenTendik($wisataCounts->get($p->id_paket, collect()));
            return [
                'id'     => $p->id_paket,
                'name'   => $p->nama_destinasi,
                'dosen'  => $split['dosen'],
                'tendik' => $split['tendik'],
                'total'  => $split['total'],
            ];
        });

        $kaosCounts = $partisipasi->groupBy('id_kaos');
        $kaosOptions = $periodeAktif->desainKaos->map(function ($k) use ($kaosCounts) {
            $split = self::splitDosenTendik($kaosCounts->get($k->id_kaos, collect()));
            return [
                'id'     => $k->id_kaos,
                'name'   => $k->nama_desain,
                'dosen'  => $split['dosen'],
                'tendik' => $split['tendik'],
                'total'  => $split['total'],
            ];
        });

        $pesertaLabels = collect($cfg['peserta']['options'] ?? [])
            ->map(fn ($o) => is_string($o) ? trim($o) : trim((string) ($o['label'] ?? '')))
            ->filter()
            ->values();

        $pesertaOptions = $pesertaLabels->map(function ($label) use ($partisipasi) {
            $matched = $partisipasi->filter(function ($pt) use ($label) {
                $val = trim((string) ($pt->pilihan_kelompok ?? ''));
                if ($val === $label || strcasecmp($val, $label) === 0) return true;
                if ($val === 'dipisah' && str_contains(strtolower($label), 'pisah')) return true;
                if ($val === 'digabung' && str_contains(strtolower($label), 'gabung')) return true;
                return false;
            });
            $split = self::splitDosenTendik($matched);
            return [
                'id'     => $label,
                'name'   => $label,
                'dosen'  => $split['dosen'],
                'tendik' => $split['tendik'],
                'total'  => $split['total'],
            ];
        })->toArray();

        $categories = [
            'peserta' => ['label' => 'Peserta', 'options' => $pesertaOptions],
            'wisata'  => ['label' => 'Tempat Wisata', 'options' => $wisataOptions->toArray()],
            'kaos'    => ['label' => 'Desain Kaos', 'options' => $kaosOptions->toArray()],
        ];

        foreach ($categories as $key => &$cat) {
            $catTotal = collect($cat['options'])->sum('total');
            $sorted = collect($cat['options'])->map(function ($o) use ($catTotal) {
                $total = $o['total'];
                $dosenPct = $total > 0 ? round(($o['dosen'] / $total) * 100) : 0;
                $tendikPct = $total > 0 ? (100 - $dosenPct) : 0;
                return $o + [
                    'dosen_pct'  => $dosenPct,
                    'tendik_pct' => $tendikPct,
                    'proporsi'   => $catTotal > 0 ? round(($total / $catTotal) * 100) : 0,
                ];
            })->sortByDesc('total')->values();

            $rank = 0;
            $prevTotal = null;
            $cat['options'] = $sorted->map(function ($o) use (&$rank, &$prevTotal) {
                if ($prevTotal === null || $o['total'] !== $prevTotal) {
                    $rank++;
                    $prevTotal = $o['total'];
                }
                return $o + ['rank' => $rank];
            });
        }
        unset($cat);

        // Filter kategori view
        $kategori = $request->query('kategori', 'semua');
        $kategori = array_key_exists($kategori, $categories) ? $kategori : 'semua';

        // Activities (Aktivitas suara masuk)
        $activitiesList = $partisipasi->map(function ($pt) {
            $u = $pt->user;
            return [
                'name'       => $u->nama ?? 'Sivitas DTEDI',
                'email'      => $u->email ?? '-',
                'unit_kerja' => $u->unit_kerja ?? '-',
                'no_telp'    => $u->no_telp ?? '-',
                'peserta'    => $pt->pilihan_kelompok ?: '—',
                'wisata'     => $pt->paketWisata->nama_destinasi ?? '-',
                'kaos'       => $pt->desainKaos->nama_desain ?? '-',
                'status'     => 'Tersimpan',
                'kaos_items' => self::buildKaosItems($pt),
            ];
        });

        if ($request->has('per_page')) {
            $reqPerPage = (int) $request->query('per_page', 10);
            $perPage = in_array($reqPerPage, [10, 25, 50, 100], true) ? $reqPerPage : 10;
            session(['vonic_per_page_polling_aktif' => $perPage]);
        } else {
            $perPage = (int) session('vonic_per_page_polling_aktif', 10);
            if (! in_array($perPage, [10, 25, 50, 100], true)) $perPage = 10;
        }
        $lastPage = max(1, (int) ceil($activitiesList->count() / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $activities = new LengthAwarePaginator(
            $activitiesList->forPage($page, $perPage)->values(),
            $activitiesList->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Rekap ukuran kaos dinamis dari detailUkuran
        $rekapKaos = self::buildRekapKaos($partisipasi, $cfg);
        $totalKaos = array_sum($rekapKaos);

        $winners = [];
        $announceCandidates = [];
        $tieCategories = [];
        foreach (['peserta', 'wisata', 'kaos'] as $catKey) {
            $opts = collect($categories[$catKey]['options'] ?? []);
            $catTotal = max(1, $opts->sum('total'));
            $top = $opts->first();
            $topTotal = $top['total'] ?? 0;
            $rank1Count = $opts->where('rank', 1)->count();
            $isTie = $rank1Count > 1;

            if ($isTie) {
                $tieCategories[] = $categories[$catKey]['label'];
            }

            $top5 = $opts->take(5)->map(fn ($o) => [
                'id'      => (string) ($o['id'] ?? $o['name']),
                'name'    => $o['name'],
                'rank'    => $o['rank'],
                'votes'   => $o['total'],
                'percent' => $o['proporsi'],
            ])->values()->all();

            $announceCandidates[$catKey] = [
                'label'    => $categories[$catKey]['label'],
                'is_tie'   => $isTie,
                'options'  => $top5,
                'selected' => (!$isTie && !empty($top5)) ? $top5[0]['id'] : '',
            ];

            $winners[$catKey] = [
                'name'    => $topTotal > 0 ? ($top['name'] ?? '—') : 'Belum ada suara',
                'votes'   => $topTotal,
                'percent' => $topTotal > 0 ? round(($topTotal / $catTotal) * 100) : 0,
            ];
        }

        return view('admin.polling.aktif', [
            'periodeId'          => $periodeAktif->id_periode,
            'title'              => $periodeAktif->nama_periode,
            'subtitle'           => 'Pemungutan suara yang sedang berjalan untuk civitas DTEDI Sekolah Vokasi UGM.',
            'countdown'          => $countdown,
            'deadline'           => $deadline,
            'totalVote'          => $totalVote,
            'categories'         => $categories,
            'winners'            => $winners,
            'announceCandidates' => $announceCandidates,
            'tieCategories'      => $tieCategories,
            'kategori'           => $kategori,
            'activities'   => $activities,
            'rekapKaos'        => $rekapKaos,
            'totalKaos'        => $totalKaos,
            'isStandalone'     => false,
            'hasActivePolling' => true,
            'canAnnounce'      => now()->gt($endDate),
        ]);
    }

    public function detail(Request $request, $id = null)
    {
        // Cari polling spesifik berdasarkan ID jika diberikan, atau ambil polling aktif / polling pertama
        $query = PeriodePolling::with(['paketWisata', 'desainKaos', 'partisipasi.user', 'partisipasi.paketWisata', 'partisipasi.desainKaos', 'partisipasi.ukuranKaos']);
        
        if ($id) {
            $periode = $query->find($id);
        } else {
            $periode = $query->where('status', 'aktif')->first() ?? $query->first();
        }

        // Jika tidak ada data di DB, gunakan fallback tampilan dummy
        if (! $periode) {
            return view('admin.polling.detail', [
                'title'      => 'Detail Polling',
                'subtitle'   => 'Rincian dan data statistik pemungutan suara.',
                'countdown'  => ['days' => 0, 'hours' => 0, 'minutes' => 0],
                'deadline'   => ['-', '-'],
                'totalVote'  => ['percent' => 0, 'received' => 0, 'pending' => 0],
                'categories' => [],
                'kategori'   => 'semua',
                'activities' => new LengthAwarePaginator(collect(), 0, 10, 1, ['path' => $request->url()]),
                'rekapKaos'  => [],
                'totalKaos'  => 0,
                'status'     => 'selesai',
            ]);
        }

        // Hitung Countdown jika aktif
        $cfg = is_array($periode->config) ? $periode->config : [];
        $endTime = $cfg['end_time'] ?? '23:59';
        $endDate = \Carbon\Carbon::parse($periode->tanggal_selesai . ' ' . $endTime);
        if (strlen((string) $endTime) === 5) {
            $endDate->endOfMinute();
        }

        if (now()->gte($endDate)) {
            $countdown = ['days' => 0, 'hours' => 0, 'minutes' => 0];
        } else {
            $diff = now()->diff($endDate);
            $countdown = [
                'days'    => max(0, $diff->days),
                'hours'   => max(0, $diff->h),
                'minutes' => max(0, $diff->i),
            ];
        }

        $deadline = [
            $endDate->translatedFormat('l'),
            $endDate->translatedFormat('d M Y, H.i') . ' WIB',
        ];

        // Gunakan snapshot final jika polling sudah selesai agar statistik & daftar pemilih tidak berubah saat akun user diedit/dihapus
        $snapshot = is_array($cfg['final_snapshot'] ?? null) ? $cfg['final_snapshot'] : null;
        if ($periode->status === 'selesai' && $snapshot) {
            $snapCategories = collect($snapshot['categories'] ?? [])->map(function ($cat) {
                $cat['options'] = collect($cat['options'] ?? []);
                return $cat;
            })->all();

            $snapActivities = collect($snapshot['activities'] ?? []);
            $perPage = (int) $request->query('per_page', 10);
            $page = max(1, (int) $request->query('page', 1));
            $activitiesPaginator = new LengthAwarePaginator(
                $snapActivities->forPage($page, $perPage)->values(),
                $snapActivities->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            $kategori = $request->query('kategori', 'semua');
            $kategori = array_key_exists($kategori, $snapCategories) ? $kategori : 'semua';

            return view('admin.polling.detail', [
                'title'      => $periode->nama_periode,
                'subtitle'   => 'Rincian dan analitik pemungutan suara sivitas DTEDI Sekolah Vokasi UGM.',
                'countdown'  => ['days' => 0, 'hours' => 0, 'minutes' => 0],
                'deadline'   => $deadline,
                'totalVote'  => $snapshot['total_vote'] ?? ['percent' => 0, 'received' => 0, 'pending' => 0],
                'categories' => $snapCategories,
                'kategori'   => $kategori,
                'activities' => $activitiesPaginator,
                'rekapKaos'  => $snapshot['rekap_kaos'] ?? [],
                'totalKaos'  => (int) ($snapshot['total_kaos'] ?? 0),
                'status'     => $periode->status,
            ]);
        }

        // Partisipasi (hanya hitung user yang masih terdaftar untuk polling yang masih aktif)
        $partisipasi = $periode->partisipasi->filter(fn($pt) => $pt->user !== null)->values();
        $totalReceived = $partisipasi->count();
        $totalSivitas = self::countActiveSivitas($totalReceived);
        $percent = $totalSivitas > 0 ? round(($totalReceived / $totalSivitas) * 100) : 0;
        $totalVote = [
            'percent'  => $percent,
            'received' => $totalReceived,
            'pending'  => max(0, $totalSivitas - $totalReceived),
        ];

        // Hitung suara per kategori
        $wisataCounts = $partisipasi->groupBy('id_paket');
        $wisataOptions = $periode->paketWisata->map(function ($p) use ($wisataCounts) {
            $split = self::splitDosenTendik($wisataCounts->get($p->id_paket, collect()));
            return [
                'name'   => $p->nama_destinasi,
                'dosen'  => $split['dosen'],
                'tendik' => $split['tendik'],
                'total'  => $split['total'],
            ];
        });

        $kaosCounts = $partisipasi->groupBy('id_kaos');
        $kaosOptions = $periode->desainKaos->map(function ($k) use ($kaosCounts) {
            $split = self::splitDosenTendik($kaosCounts->get($k->id_kaos, collect()));
            return [
                'name'   => $k->nama_desain,
                'dosen'  => $split['dosen'],
                'tendik' => $split['tendik'],
                'total'  => $split['total'],
            ];
        });

        $pesertaLabels = collect($cfg['peserta']['options'] ?? [])
            ->map(fn ($o) => is_string($o) ? trim($o) : trim((string) ($o['label'] ?? '')))
            ->filter()
            ->values();

        $pesertaOptions = $pesertaLabels->map(function ($label) use ($partisipasi) {
            $matched = $partisipasi->filter(function ($pt) use ($label) {
                $val = trim((string) ($pt->pilihan_kelompok ?? ''));
                if ($val === $label || strcasecmp($val, $label) === 0) return true;
                if ($val === 'dipisah' && str_contains(strtolower($label), 'pisah')) return true;
                if ($val === 'digabung' && str_contains(strtolower($label), 'gabung')) return true;
                return false;
            });
            $split = self::splitDosenTendik($matched);
            return [
                'name'   => $label,
                'dosen'  => $split['dosen'],
                'tendik' => $split['tendik'],
                'total'  => $split['total'],
            ];
        })->toArray();

        $categories = [
            'peserta' => ['label' => 'Peserta', 'options' => $pesertaOptions],
            'wisata'  => ['label' => 'Tempat Wisata', 'options' => $wisataOptions->toArray()],
            'kaos'    => ['label' => 'Desain Kaos', 'options' => $kaosOptions->toArray()],
        ];

        foreach ($categories as $key => &$cat) {
            $catTotal = collect($cat['options'])->sum('total');
            $cat['options'] = collect($cat['options'])->map(function ($o) use ($catTotal) {
                $total = $o['total'];
                return $o + [
                    'dosen_pct'  => $total > 0 ? round(($o['dosen'] / $total) * 100) : 0,
                    'tendik_pct' => $total > 0 ? round(($o['tendik'] / $total) * 100) : 0,
                    'proporsi'   => $catTotal > 0 ? round(($total / $catTotal) * 100) : 0,
                ];
            })->sortByDesc('total')->values();
        }
        unset($cat);

        $kategori = $request->query('kategori', 'semua');
        $kategori = array_key_exists($kategori, $categories) ? $kategori : 'semua';

        // Activities
        $activitiesList = $partisipasi->map(function ($pt) {
            $u = $pt->user;
            return [
                'name'       => $u->nama ?? 'Sivitas DTEDI',
                'email'      => $u->email ?? '-',
                'unit_kerja' => $u->unit_kerja ?? '-',
                'no_telp'    => $u->no_telp ?? '-',
                'peserta'    => $pt->pilihan_kelompok ?: '—',
                'wisata'     => $pt->paketWisata->nama_destinasi ?? '-',
                'kaos'       => $pt->desainKaos->nama_desain ?? '-',
                'status'     => 'Tersimpan',
                'kaos_items' => self::buildKaosItems($pt),
            ];
        });

        if ($request->has('per_page')) {
            $reqPerPage = (int) $request->query('per_page', 10);
            $perPage = in_array($reqPerPage, [10, 25, 50, 100], true) ? $reqPerPage : 10;
            session(['vonic_per_page_polling_aktif' => $perPage]);
        } else {
            $perPage = (int) session('vonic_per_page_polling_aktif', 10);
            if (! in_array($perPage, [10, 25, 50, 100], true)) $perPage = 10;
        }
        $lastPage = max(1, (int) ceil($activitiesList->count() / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $activities = new LengthAwarePaginator(
            $activitiesList->forPage($page, $perPage)->values(),
            $activitiesList->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $rekapKaos = self::buildRekapKaos($partisipasi, $cfg);
        $totalKaos = array_sum($rekapKaos);

        return view('admin.polling.detail', [
            'title'      => $periode->nama_periode,
            'subtitle'   => 'Rincian dan analitik pemungutan suara sivitas DTEDI Sekolah Vokasi UGM.',
            'countdown'  => $countdown,
            'deadline'   => $deadline,
            'totalVote'  => $totalVote,
            'categories' => $categories,
            'kategori'   => $kategori,
            'activities' => $activities,
            'rekapKaos'  => $rekapKaos,
            'totalKaos'  => $totalKaos,
            'status'     => $periode->status,
        ]);
    }

    public function announce(Request $request)
    {
        $request->validate([
            'winner_peserta'   => 'required|string|max:150',
            'winner_wisata_id' => 'required|integer',
            'winner_kaos_id'   => 'required|integer',
        ], [
            'winner_peserta.required'   => 'Pilih pemenang untuk kategori Peserta terlebih dahulu.',
            'winner_wisata_id.required' => 'Pilih pemenang untuk kategori Tempat Wisata terlebih dahulu.',
            'winner_kaos_id.required'   => 'Pilih pemenang untuk kategori Desain Kaos terlebih dahulu.',
        ]);

        $lock = \Illuminate\Support\Facades\Cache::lock('vonic_polling_announce_lock', 5);
        if (! $lock->get()) {
            return redirect()->route('admin.polling.aktif')
                ->with('error', 'Proses pengumuman sedang dijalankan oleh admin lain. Silakan periksa kembali status terbaru.');
        }

        try {
            $periodeAnnounced = \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
                $periodeAktif = PeriodePolling::where('status', 'aktif')->lockForUpdate()->first();
                if (! $periodeAktif) {
                    return null;
                }

                $cfg = is_array($periodeAktif->config) ? $periodeAktif->config : [];
                $cfg['final_snapshot'] = self::buildFinalSnapshot($periodeAktif);
                $cfg['announced_winners'] = [
                    'peserta'  => trim((string) $request->input('winner_peserta')),
                    'id_paket' => (int) $request->input('winner_wisata_id'),
                    'id_kaos'  => (int) $request->input('winner_kaos_id'),
                ];
                $cfg['announced_at'] = now()->toDateTimeString();

                $periodeAktif->config = $cfg;
                $periodeAktif->status = 'selesai';
                $periodeAktif->is_public = 1;
                $periodeAktif->save();

                return $periodeAktif;
            });

            if (! $periodeAnnounced) {
                return redirect()->route('admin.polling.arsip')
                    ->with('error', 'Polling sudah diumumkan atau tidak lagi berstatus aktif.');
            }

            $users = \App\Models\User::where('role', 'user')->get();
            foreach ($users as $u) {
                \App\Models\Notifikasi::kirim(
                    $u->id_user,
                    'Hasil Polling Tersedia',
                    'Hasil resmi polling "' . $periodeAnnounced->nama_periode . '" telah diumumkan. Lihat hasilnya sekarang!',
                    '/riwayat'
                );
            }

            \App\Services\AdminActivityLogger::log(
                'Umumkan Hasil Polling',
                'Mengumumkan hasil resmi polling "' . $periodeAnnounced->nama_periode . '" dan memindahkannya ke arsip.'
            );

            return redirect()->route('admin.polling.arsip')
                ->with('success', 'Hasil voting resmi berhasil dipublikasikan dan dipindahkan ke arsip!');
        } finally {
            $lock->release();
        }
    }

    public static function buildFinalSnapshot(PeriodePolling $periode): array
    {
        $periode->loadMissing(['paketWisata', 'desainKaos', 'partisipasi.user', 'partisipasi.paketWisata', 'partisipasi.desainKaos', 'partisipasi.ukuranKaos']);
        $cfg = is_array($periode->config) ? $periode->config : [];

        $partisipasi = $periode->partisipasi->filter(fn ($pt) => $pt->user !== null)->values();
        $totalReceived = $partisipasi->count();
        $totalSivitas = self::countActiveSivitas($totalReceived);
        $percent = $totalSivitas > 0 ? round(($totalReceived / $totalSivitas) * 100) : 0;

        $wisataCounts = $partisipasi->groupBy('id_paket');
        $wisataOptions = $periode->paketWisata->map(function ($p) use ($wisataCounts) {
            $split = self::splitDosenTendik($wisataCounts->get($p->id_paket, collect()));
            return ['name' => $p->nama_destinasi, 'dosen' => $split['dosen'], 'tendik' => $split['tendik'], 'total' => $split['total']];
        });

        $kaosCounts = $partisipasi->groupBy('id_kaos');
        $kaosOptions = $periode->desainKaos->map(function ($k) use ($kaosCounts) {
            $split = self::splitDosenTendik($kaosCounts->get($k->id_kaos, collect()));
            return ['name' => $k->nama_desain, 'dosen' => $split['dosen'], 'tendik' => $split['tendik'], 'total' => $split['total']];
        });

        $pesertaLabels = collect($cfg['peserta']['options'] ?? [])
            ->map(fn ($o) => is_string($o) ? trim($o) : trim((string) ($o['label'] ?? '')))
            ->filter()
            ->values();

        $pesertaOptions = $pesertaLabels->map(function ($label) use ($partisipasi) {
            $matched = $partisipasi->filter(fn ($pt) => (string) ($pt->pilihan_kelompok ?? '') === $label);
            $split = self::splitDosenTendik($matched);
            return ['name' => $label, 'dosen' => $split['dosen'], 'tendik' => $split['tendik'], 'total' => $split['total']];
        })->toArray();

        $categories = [
            'peserta' => ['label' => 'Peserta', 'options' => $pesertaOptions],
            'wisata'  => ['label' => 'Tempat Wisata', 'options' => $wisataOptions->toArray()],
            'kaos'    => ['label' => 'Desain Kaos', 'options' => $kaosOptions->toArray()],
        ];

        foreach ($categories as $key => &$cat) {
            $catTotal = collect($cat['options'])->sum('total');
            $sorted = collect($cat['options'])->map(function ($o) use ($catTotal) {
                $total = $o['total'];
                $dosenPct = $total > 0 ? round(($o['dosen'] / $total) * 100) : 0;
                $tendikPct = $total > 0 ? (100 - $dosenPct) : 0;
                return $o + [
                    'dosen_pct'  => $dosenPct,
                    'tendik_pct' => $tendikPct,
                    'proporsi'   => $catTotal > 0 ? round(($total / $catTotal) * 100) : 0,
                ];
            })->sortByDesc('total')->values();

            $rank = 0;
            $prevTotal = null;
            $cat['options'] = $sorted->map(function ($o) use (&$rank, &$prevTotal) {
                if ($prevTotal === null || $o['total'] !== $prevTotal) {
                    $rank++;
                    $prevTotal = $o['total'];
                }
                return $o + ['rank' => $rank];
            })->all();
        }
        unset($cat);

        $activities = $partisipasi->map(function ($pt) {
            $u = $pt->user;
            return [
                'name'       => $u->nama ?? 'Sivitas DTEDI',
                'email'      => $u->email ?? '-',
                'unit_kerja' => $u->unit_kerja ?? '-',
                'no_telp'    => $u->no_telp ?? '-',
                'peserta'    => $pt->pilihan_kelompok ?: '—',
                'wisata'     => $pt->paketWisata->nama_destinasi ?? '-',
                'kaos'       => $pt->desainKaos->nama_desain ?? '-',
                'status'     => 'Tersimpan',
                'kaos_items' => self::buildKaosItems($pt),
            ];
        })->values()->all();

        $rekapKaos = self::buildRekapKaos($partisipasi, $cfg);

        return [
            'total_sivitas'  => $totalSivitas,
            'total_received' => $totalReceived,
            'total_pending'  => max(0, $totalSivitas - $totalReceived),
            'total_vote'     => [
                'percent'  => $percent,
                'received' => $totalReceived,
                'pending'  => max(0, $totalSivitas - $totalReceived),
            ],
            'categories'     => $categories,
            'activities'     => $activities,
            'rekap_kaos'     => $rekapKaos,
            'total_kaos'     => array_sum($rekapKaos),
        ];
    }

    public function exportKaos(Request $request)
    {
        $periodeAktif = PeriodePolling::with(['partisipasi.user', 'partisipasi.ukuranKaos', 'partisipasi.detailUkuran.ukuranKaos'])
            ->where('status', 'aktif')
            ->orderByDesc('id_periode')
            ->first();

        if (! $periodeAktif) {
            return back()->with('error', 'Belum ada polling aktif untuk diunduh datanya.');
        }

        $lock = \Illuminate\Support\Facades\Cache::lock('vonic_user_phone_sync_lock', 5);
        if (! $lock->get()) {
            return back()->with('error', 'Terjadi kesalahan: data nomor telepon sedang diperbarui oleh admin atau user lain. Silakan coba unduh kembali.');
        }

        $rows = [];
        try {
            $partisipasi = $periodeAktif->partisipasi->filter(fn ($pt) => $pt->user !== null)->values();
            $emails = $partisipasi->map(fn ($pt) => strtolower(trim((string) $pt->user->email)))->filter()->unique()->values();
            $phoneByEmail = \App\Models\User::whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $emails)
                ->pluck('no_telp', 'email')
                ->mapWithKeys(fn ($telp, $em) => [strtolower(trim((string) $em)) => $telp])
                ->all();

            $no = 1;
            foreach ($partisipasi as $pt) {
                $emailKey = strtolower(trim((string) ($pt->user->email ?? '')));
                $noTelpRaw = trim((string) ($phoneByEmail[$emailKey] ?? $pt->user->no_telp ?? ''));
                // Format ="..." agar Excel tidak mengubah nomor HP menjadi notasi ilmiah (8.95394E+11) dan tidak menghapus angka 0 di depan
                $noTelpCsv = ($noTelpRaw !== '' && $noTelpRaw !== '-') ? '="' . $noTelpRaw . '"' : '-';
                $items = self::buildKaosItems($pt);
                if (empty($items)) {
                    $rows[] = [
                        $no++,
                        $pt->user->nama ?? 'Sivitas',
                        $pt->user->email ?? '-',
                        $noTelpCsv,
                        '-',
                        0,
                    ];
                } else {
                    foreach ($items as $item) {
                        $rows[] = [
                            $no++,
                            $pt->user->nama ?? 'Sivitas',
                            $pt->user->email ?? '-',
                            $noTelpCsv,
                            $item['size'],
                            $item['jumlah'],
                        ];
                    }
                }
            }
        } finally {
            $lock->release();
        }

        $filename = 'data-ukuran-kaos-peserta-' . date('Ymd-His') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            fputcsv($handle, ['No', 'Nama', 'Email', 'No. Telp', 'Ukuran Kaos', 'Jumlah']);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
