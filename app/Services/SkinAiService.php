<?php

namespace App\Services;

use App\Data\SatgasMatrixConfig;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanTempat;
use App\Models\Pengajuan;
use App\Models\ProgramKerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Models\WorkflowState;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Layanan AI Hibrida untuk SKIN ITG.
 *
 * Berjalan 100% gratis secara built-in menggunakan konteks langsung database
 * & aturan deterministik SKIN ITG, dan otomatis dapat disambungkan ke Ollama
 * (server internal itg.ac.id / lokal), Gemini API, atau OpenAI API via .env
 * dengan fallback aman agar aplikasi tidak pernah gagal jika layanan AI eksternal mati.
 */
class SkinAiService
{
    public function __construct(
        private SatgasRiskEngine $riskEngine
    ) {}

    public function activeProviderLabel(): string
    {
        return match (config('services.skin_ai.provider', 'built_in')) {
            'ollama' => 'Ollama Lokal / Kampus (Fallback Built-in)',
            'gemini' => 'Google Gemini (Fallback Built-in)',
            'openai' => 'OpenAI (Fallback Built-in)',
            default => 'SKIN AI Lokal (Gratis Offline)',
        };
    }

    /**
     * Jawab pertanyaan pengguna dengan konteks role & database live SKIN ITG.
     */
    public function chat(User $user, string $question): array
    {
        $context = $this->buildLiveUserContext($user);
        $provider = (string) config('services.skin_ai.provider', 'built_in');

        $externalReply = null;
        $providerUsed = 'built_in';

        if (in_array($provider, ['ollama', 'gemini', 'openai'], true)) {
            $externalReply = $this->callExternalLlm(
                $provider,
                $this->buildSystemPrompt($context),
                $question
            );
            if ($externalReply !== null && trim($externalReply) !== '') {
                $providerUsed = $provider;
            }
        }

        if ($externalReply !== null && trim($externalReply) !== '') {
            return [
                'reply' => trim($externalReply),
                'provider_used' => $providerUsed,
                'suggestions' => $this->defaultSuggestionsForRole($context['role']),
                'links' => $context['links'],
            ];
        }

        return [
            'reply' => $this->answerWithBuiltInEngine($question, $context),
            'provider_used' => 'built_in',
            'suggestions' => $this->defaultSuggestionsForRole($context['role']),
            'links' => $context['links'],
        ];
    }

    /**
     * Rekomendasikan preset & kode matriks Satgas PPKPT dari deskripsi bebas pengguna.
     * Kalkulasi skor & kategori akhir tetap melewati SatgasRiskEngine deterministik.
     */
    public function suggestSatgasFromText(string $description): array
    {
        $text = Str::lower(trim($description));
        $reasons = [];

        $hasProhibited = Str::contains($text, ['ospek', 'plonco', 'perpeloncoan', 'hukum fisik', 'bentak', 'alkohol', 'miras', 'senjata tajam', 'asusila']);
        $menginap = Str::contains($text, ['menginap', 'bermalam', 'kemah', 'camping', 'villa', 'makrab', 'mabit', '2 hari', '3 hari', 'tenda']);
        $luarKampus = $menginap || Str::contains($text, ['luar kampus', 'luar kota', 'pantai', 'gunung', 'hutan', 'desa', 'wisata', 'bandung', 'jakarta', 'kunjungan industri', 'studi banding', 'pengmas', 'baksos']);
        $isFisik = Str::contains($text, ['futsal', 'basket', 'lomba lari', 'panjat', 'mendaki', 'outbond', 'outbound', 'olahraga', 'turnamen', 'renang', 'bela diri', 'fisik']);
        $isBus = Str::contains($text, ['bus', 'angkot', 'travel', 'sewa mobil', 'konvoi', 'truk']);
        $isPelantikan = Str::contains($text, ['pelantikan', 'dies natalis', 'wisuda', 'konser', 'festival', 'pameran', 'akbar', 'besar', 'ramai']);
        $isMalam = Str::contains($text, ['malam', '21.00', '22.00', '23.00', 'dini hari', 'subuh']);

        // Pilih preset awal & kode standar
        if ($menginap) {
            $preset = 'r4';
            $kodeJ = [$isFisik ? 'J23' : 'J24'];
            $kodeL = ['L11'];
            $kodeF = [$isFisik ? 'F06' : 'F02'];
            $kodeRK = ['RK05'];
            $kodeTR = [$isBus ? 'TR04' : 'TR01'];
            $kodeIN = ['IN01', 'IN02'];
            $kodeE = ['E02'];
            $reasons[] = 'Terdeteksi aktivitas menginap/bermalam (mengarah ke R4 Sangat Tinggi & wajib telaah Satgas + berita acara).';
        } elseif ($luarKampus || $isFisik || $isMalam) {
            $preset = 'r3';
            $kodeJ = [$isFisik ? 'J16' : 'J17'];
            $kodeL = [$luarKampus ? 'L08' : 'L01'];
            $kodeF = [$isFisik ? 'F04' : 'F02'];
            $kodeRK = ['RK01'];
            $kodeTR = [$isBus ? 'TR04' : 'TR01'];
            $kodeIN = [];
            $kodeE = [$luarKampus ? 'E03' : 'E01'];
            if ($luarKampus) {
                $reasons[] = 'Terdeteksi lokasi luar kampus (memerlukan pengawasan Satgas kategori R3/R4).';
            }
            if ($isFisik) {
                $reasons[] = 'Terdeteksi aktivitas fisik/olahraga yang butuh mitigasi keselamatan.';
            }
            if ($isMalam) {
                $reasons[] = 'Terdeteksi jadwal melewati malam hari.';
            }
        } elseif ($isPelantikan) {
            $preset = 'r2';
            $kodeJ = ['J12'];
            $kodeL = ['L01'];
            $kodeF = ['F01'];
            $kodeRK = ['RK01'];
            $kodeTR = ['TR01'];
            $kodeIN = [];
            $kodeE = ['E01'];
            $reasons[] = 'Terdeteksi acara kampus berskala ramai/seremonial (jalur R2 Notifikasi Satgas tanpa antrean telaah).';
        } else {
            $preset = 'r1';
            $kodeJ = ['J03'];
            $kodeL = ['L01'];
            $kodeF = ['F01'];
            $kodeRK = ['RK01'];
            $kodeTR = ['TR01'];
            $kodeIN = [];
            $kodeE = ['E01'];
            $reasons[] = 'Terdeteksi kegiatan rutin/seminar/rapat di dalam kampus jam kerja (jalur Reguler R1).';
        }

        if ($hasProhibited) {
            $reasons[] = 'PERINGATAN: Deskripsi menyebut unsur yang berpotensi masuk kategori R5 Terlarang (perpeloncoan/alkohol/kekerasan). Wajib dihilangkan dari rancangan acara.';
        }

        $cleanB = [];
        foreach (array_keys(SatgasMatrixConfig::unsurTerlarang()) as $code) {
            $cleanB[$code] = 'tidak';
        }

        $eval = $this->riskEngine->evaluate([
            'waktu' => [
                'jam_mulai' => '08:00',
                'jam_selesai' => $isMalam ? '22:00' : '16:00',
                'menginap' => $menginap ? 'ya' : 'tidak',
            ],
            'lokasi' => [
                'dalam_area_kampus' => $luarKampus ? 'tidak' : 'ya',
            ],
            'kode_j' => $kodeJ,
            'kode_l' => $kodeL,
            'kode_f' => $kodeF,
            'kode_rk' => $kodeRK,
            'kode_tr' => $kodeTR,
            'kode_in' => $kodeIN,
            'kode_e' => $kodeE,
            'jawaban_b' => $cleanB,
        ]);

        return [
            'preset' => $preset,
            'menginap' => $menginap ? 'ya' : 'tidak',
            'dalam_area_kampus' => $luarKampus ? 'tidak' : 'ya',
            'kode_j' => $kodeJ,
            'kode_l' => $kodeL,
            'kode_f' => $kodeF,
            'kode_rk' => $kodeRK,
            'kode_tr' => $kodeTR,
            'kode_in' => $kodeIN,
            'kode_e' => $kodeE,
            'estimated_category' => $eval['kategori_akhir'],
            'estimated_score' => $eval['skor_total'],
            'has_prohibited_hint' => $hasProhibited,
            'reasons' => $reasons,
            'required_docs' => $eval['kontrol_status']['lampiran_kondisional'] ?? [],
            'provider_used' => 'built_in',
        ];
    }

    /**
     * Ringkas pengajuan secara cerdas untuk verifikator tanpa membocorkan nominal dana ke Satgas PPKPT.
     */
    public function summarizePengajuanForVerifikator(Pengajuan $pengajuan, User $viewer): array
    {
        $pengajuan->loadMissing(['user', 'state', 'satgasRiskAssessment', 'histori.user']);
        $isSatgas = $viewer->hasRole('satgas_ppks');
        $isHima = $pengajuan->isHima();
        $assessment = $pengajuan->satgasRiskAssessment;
        $kategori = $pengajuan->kategori_risiko ?? $assessment?->kategori_akhir ?? 'R1';
        $urgensi = $pengajuan->statusUrgensi();

        $points = [];
        $points[] = 'Penyelenggara: ' . ($pengajuan->user?->name ?? '-') . ($isHima ? ' (HIMA ' . ($pengajuan->user?->effectiveProdi() ?? '-') . ')' : ' (Non-HIMA/Ormawa Institut)');
        $points[] = 'Jadwal & Lokasi: ' . ($pengajuan->tanggal_mulai_kegiatan?->format('d/m/Y') ?? $pengajuan->tanggal_pengajuan ?? '-')
            . ' di ' . ($assessment?->lokasi_json['nama_lokasi'] ?? ($pengajuan->kategori_kegiatan === 'luar_kampus' ? 'Luar Kampus' : 'Area Kampus ITG'));
        $points[] = 'Risiko Satgas PPKPT: ' . $kategori . ' (Skor ' . ($assessment?->skor_total ?? $pengajuan->skor_risiko ?? 0) . ') — '
            . (in_array($kategori, ['R3', 'R4'], true) ? 'Wajib telaah tertulis Satgas' : ($kategori === 'R2' ? 'Notifikasi informasi ke Satgas' : 'Jalur reguler'));

        if (! $isSatgas) {
            $saldo = (float) ($pengajuan->user?->saldo ?? 0);
            $dana = (float) $pengajuan->dana_diajukan;
            $points[] = 'Anggaran: Mengajukan Rp ' . number_format($dana, 0, ',', '.')
                . ' dari sisa saldo kas Rp ' . number_format($saldo, 0, ',', '.')
                . ($dana > $saldo ? ' (PERINGATAN: melebihi sisa saldo!)' : ' (Masih dalam batas pagu).');
        } else {
            $points[] = 'Fokus Satgas PPKPT: Telaah keselamatan lokasi, rasio pendamping institusi, protokol darurat, dan bebas unsur terlarang B01–B22 (info anggaran disembunyikan khusus peran Satgas).';
        }

        if ($urgensi && $urgensi['is_urgent']) {
            $points[] = 'Prioritas Waktu: ' . $urgensi['label'] . ' — disarankan segera diputuskan agar panitia siap operasional.';
        }

        $warnings = [];
        if (! $isSatgas && (float) $pengajuan->dana_diajukan > (float) ($pengajuan->user?->saldo ?? 0)) {
            $warnings[] = 'Nominal dana melebihi sisa saldo organisasi.';
        }
        if (in_array($kategori, ['R3', 'R4'], true) && empty($assessment?->dokumen_files['file_pakta_ppks'] ?? $pengajuan->file_pakta_ppks)) {
            $warnings[] = 'Periksa kelengkapan Pakta Integritas PPKPT untuk kategori ' . $kategori . '.';
        }
        if ($isHima && $viewer->hasRole('dekanat')) {
            $warnings[] = in_array($kategori, ['R3', 'R4'], true)
                ? 'Setelah disetujui Dekanat, berkas wajib lanjut ke Satgas PPKPT sebelum ke Bendahara/Izin.'
                : 'Untuk R1/R2, persetujuan Dekanat langsung menuju Bendahara/Izin dengan notifikasi otomatis ke BKHM & WR3.';
        }

        $roleChecklist = match (true) {
            $viewer->hasRole('prodi') => 'Pastikan kegiatan sesuai prodi, ada dosen pembina, dan tidak bentrok jadwal kuliah.',
            $viewer->hasRole('dekanat') => 'Pastikan rekomendasi Kaprodi sudah sesuai sebelum menerbitkan pengesahan tingkat fakultas.',
            $isSatgas => 'Periksa B01–B22, daftar pendamping wajib, SOP kegiatan, dan buat berita acara bila kategori R4.',
            $viewer->hasRole('bkhm') => 'Pastikan penomoran surat lengkap sebelum meneruskan pengesahan ke WR III.',
            $viewer->hasRole('wr3') => 'Konfirmasi pengesahan BKHM dan ketersediaan anggaran sebelum tanda tangan akhir.',
            $viewer->hasRole('bendahara') => 'Verifikasi nominal pencairan dan unggah bukti transfer resmi.',
            default => 'Tinjau kelengkapan berkas proposal dan histori status sebelum mengambil keputusan.',
        };

        $summaryText = implode("\n", array_map(fn ($p) => '• ' . $p, $points));
        if (config('services.skin_ai.provider', 'built_in') !== 'built_in') {
            $llm = $this->callExternalLlm(
                (string) config('services.skin_ai.provider'),
                'Anda adalah asisten verifikator sistem kemahasiswaan ITG. Buat ringkasan padat maks 5 poin berbahasa Indonesia dari fakta berikut. JANGAN menambah angka atau nominal yang tidak diberikan.',
                $summaryText . "\nChecklist peran: " . $roleChecklist
            );
            if ($llm !== null && trim($llm) !== '') {
                $summaryText = trim($llm);
            }
        }

        return [
            'summary' => $summaryText,
            'points' => $points,
            'warnings' => $warnings,
            'role_checklist' => $roleChecklist,
            'provider_used' => config('services.skin_ai.provider', 'built_in') !== 'built_in' ? (string) config('services.skin_ai.provider') : 'built_in',
        ];
    }

    private function buildLiveUserContext(User $user): array
    {
        $role = $user->roles->first()?->name ?? 'ormawa';
        $today = now()->toDateString();

        // Antrean tugas sesuai peran
        $pendingProposals = collect();
        $extraLines = [];
        $links = [
            ['label' => 'Dashboard Utama', 'url' => route('dashboard')],
        ];

        if ($role === 'ormawa') {
            $pendingProposals = Pengajuan::with('state')->where('user_id', $user->id)->latest()->take(5)->get();
            $prokerMenunggu = $user->isHima()
                ? ProgramKerja::where('user_id', $user->id)->where('status_prodi', 'menunggu')->count()
                : 0;
            $extraLines[] = 'Organisasi: ' . $user->name . ($user->isHima() ? ' (HIMA ' . ($user->effectiveProdi() ?? '-') . ')' : ' (UKM)');
            $extraLines[] = 'Sisa saldo kas: Rp ' . number_format((float) $user->saldo, 0, ',', '.');
            if ($prokerMenunggu > 0) {
                $extraLines[] = 'Proker menunggu ACC Kaprodi: ' . $prokerMenunggu;
            }
            $links[] = ['label' => 'Buat Pengajuan', 'url' => route('pengajuan.create')];
            $links[] = ['label' => 'Daftar Pengajuan', 'url' => route('pengajuan.index')];
        } elseif ($role === 'prodi') {
            $q = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::PRODI_REVIEW))->forProdiUser($user);
            $pendingProposals = $q->latest()->take(5)->get();
            $pinjamTempat = PeminjamanTempat::where('status_prodi', 'pending')->forProdiUser($user)->count();
            $pinjamBarang = PeminjamanBarang::where('status_prodi', 'pending')->forProdiUser($user)->count();
            $prokerCount = ProgramKerja::where('status_prodi', 'menunggu')->forProdiUser($user)->count();
            $extraLines[] = 'Scope Prodi: ' . ($user->effectiveProdi() ?? $user->prodi ?? '-');
            $extraLines[] = "Antrean HIMA: {$pendingProposals->count()} proposal, {$prokerCount} proker, " . ($pinjamTempat + $pinjamBarang) . " peminjaman sarpras.";
            $links[] = ['label' => 'Antrean Verifikasi', 'url' => route('verifikasi.index')];
            $links[] = ['label' => 'ACC Program Kerja', 'url' => route('proker.index')];
        } elseif ($role === 'dekanat') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::DEKANAT_REVIEW))->forDekanatUser($user)->latest()->take(5)->get();
            $extraLines[] = 'Scope Fakultas: ' . ($user->effectiveFakultas() ?? $user->fakultas ?? '-');
            $extraLines[] = "Antrean Dekanat: {$pendingProposals->count()} proposal HIMA menunggu pengesahan.";
            $links[] = ['label' => 'Antrean Verifikasi', 'url' => route('verifikasi.index')];
            $links[] = ['label' => 'Transparansi Dana HIMA', 'url' => route('monitoring.dana')];
        } elseif ($role === 'satgas_ppks') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::PPKS_REVIEW))->latest()->take(5)->get();
            $infoR1R2 = Pengajuan::whereHas('state', fn ($s) => $s->whereNotIn('name', [WorkflowState::DRAFT, WorkflowState::CANCELLED, WorkflowState::REJECTED]))
                ->whereIn('kategori_risiko', ['R1', 'R2'])->count();
            $extraLines[] = "Antrean telaah R3/R4 Satgas: {$pendingProposals->count()} proposal. Kegiatan informasi R1/R2: {$infoR1R2}.";
            $links[] = ['label' => 'Antrean Telaah Satgas', 'url' => route('verifikasi.index')];
        } elseif ($role === 'bkhm') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::BPM_APPROVED))->latest()->take(5)->get();
            $extraLines[] = "Antrean proposal BKHM: {$pendingProposals->count()} proposal.";
            $links[] = ['label' => 'Antrean Verifikasi', 'url' => route('verifikasi.index')];
        } elseif ($role === 'wr3') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::BKHM_APPROVED))->latest()->take(5)->get();
            $spPending = SuratPeringatan::menungguValidasi()->count();
            $extraLines[] = "Antrean pengesahan WR3: {$pendingProposals->count()} proposal, {$spPending} surat peringatan.";
            $links[] = ['label' => 'Antrean Verifikasi', 'url' => route('verifikasi.index')];
            $links[] = ['label' => 'Validasi SP', 'url' => route('wr3.sp.index')];
        } elseif ($role === 'bem') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::SUBMITTED))->latest()->take(5)->get();
            $extraLines[] = "Antrean verifikasi BEM: {$pendingProposals->count()} proposal.";
            $links[] = ['label' => 'Antrean Verifikasi', 'url' => route('verifikasi.index')];
        } elseif ($role === 'bpm') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::BEM_APPROVED))->latest()->take(5)->get();
            $extraLines[] = "Antrean verifikasi BPM: {$pendingProposals->count()} proposal.";
            $links[] = ['label' => 'Antrean Verifikasi', 'url' => route('verifikasi.index')];
            $links[] = ['label' => 'Monitoring Anggaran', 'url' => route('bpm.anggaran.index')];
        } elseif ($role === 'bendahara') {
            $pendingProposals = Pengajuan::with(['user', 'state'])->whereHas('state', fn ($s) => $s->where('name', WorkflowState::TO_TREASURER))->latest()->take(5)->get();
            $extraLines[] = "Antrean pencairan Bendahara: {$pendingProposals->count()} pengajuan siap cair.";
            $links[] = ['label' => 'Antrean Pencairan', 'url' => route('verifikasi.index')];
        } elseif ($role === 'sarpras') {
            $tempatPending = PeminjamanTempat::where('status_sarpras', 'pending')
                ->where(fn ($q) => $q->where('status_prodi', 'disetujui')->orWhere(fn ($sub) => $sub->whereNull('status_prodi')->where('status_bkhm', 'disetujui')))
                ->count();
            $barangPending = PeminjamanBarang::where('status_sarpras', 'pending')
                ->where(fn ($q) => $q->where('status_prodi', 'disetujui')->orWhere(fn ($sub) => $sub->whereNull('status_prodi')->where('status_bkhm', 'disetujui')))
                ->count();
            $extraLines[] = "Antrean Sarpras: {$tempatPending} peminjaman tempat, {$barangPending} peminjaman barang.";
            $links[] = ['label' => 'Verifikasi Peminjaman', 'url' => route('peminjaman.verifikasi.index')];
        }

        // Agenda mendatang ringkas (aman tanpa membocorkan nominal dana)
        $agendaQuery = Pengajuan::with(['user', 'state'])
            ->whereHas('state', fn ($s) => $s->whereNotIn('name', [WorkflowState::DRAFT, WorkflowState::CANCELLED, WorkflowState::REJECTED]))
            ->whereNotNull('tanggal_mulai_kegiatan')
            ->where('tanggal_mulai_kegiatan', '>=', $today)
            ->orderBy('tanggal_mulai_kegiatan', 'asc');
        if ($role === 'prodi') {
            $agendaQuery->forProdiUser($user);
        } elseif ($role === 'dekanat') {
            $agendaQuery->forDekanatUser($user);
        }
        $upcomingAgenda = $agendaQuery->take(5)->get();

        // Ringkasan pagu agregat untuk role non-Satgas & non-Ormawa tunggal
        $budgetSummary = null;
        if (in_array($role, ['wr3', 'bkhm', 'bem', 'bpm', 'bendahara', 'admin'], true)) {
            $paguUsers = User::whereNotNull('saldo_awal')->get(['saldo_awal', 'saldo']);
            $pagu = (float) $paguUsers->sum('saldo_awal');
            $sisa = (float) $paguUsers->sum('saldo');
            $budgetSummary = [
                'pagu' => $pagu,
                'terpakai' => max(0, $pagu - $sisa),
                'sisa' => $sisa,
                'jumlah_lembaga' => $paguUsers->count(),
            ];
        }

        return [
            'user' => $user,
            'role' => $role,
            'pending' => $pendingProposals,
            'upcoming' => $upcomingAgenda,
            'budget_summary' => $budgetSummary,
            'extra_lines' => $extraLines,
            'links' => $links,
        ];
    }

    private function answerWithBuiltInEngine(string $question, array $ctx): string
    {
        $q = Str::lower(trim($question));
        $role = $ctx['role'];
        $user = $ctx['user'];

        if ($q === '' || Str::contains($q, ['halo', 'hai', 'hello', 'mulai', 'bantu', 'fitur apa'])) {
            $header = "Halo **{$user->name}** (`{$role}`)! Saya **SKIN AI**, asisten cerdas terintegrasi untuk memantau tugas, jadwal, aturan alur, dan simulasi risiko.\n\n";
            $status = ! empty($ctx['extra_lines']) ? implode("\n", array_map(fn ($l) => "• {$l}", $ctx['extra_lines'])) : '';
            return $header . $status . "\n\nSilakan tanyakan antrean tugas, agenda mendatang, aturan HIMA/UKM, atau klasifikasi risiko Satgas R1–R5.";
        }

        if (Str::contains($q, ['antrean', 'tugas', 'pending', 'verifikasi', 'cek status', 'pengajuan saya'])) {
            $lines = $ctx['extra_lines'];
            if ($ctx['pending']->isNotEmpty()) {
                $lines[] = 'Daftar terbaru:';
                foreach ($ctx['pending'] as $item) {
                    $lines[] = "- **{$item->nama_kegiatan}** ({$item->user?->name}) — *" . ($item->state?->label ?? '-') . '*';
                }
            } else {
                $lines[] = 'Belum ada antrean proposal yang tertunda saat ini.';
            }
            return implode("\n", $lines);
        }

        if (Str::contains($q, ['saldo', 'dana', 'anggaran', 'kas', 'pagu', 'pencairan'])) {
            if ($role === 'satgas_ppks') {
                return 'Sesuai kebijakan privasi peran Satgas PPKPT, rincian nominal anggaran dan bukti transfer tidak ditampilkan pada akun Satgas agar telaah tetap fokus pada keselamatan dan kepatuhan PPKPT.';
            }
            if ($role === 'ormawa') {
                return "Saldo kas **{$user->name}** saat ini tersisa **Rp " . number_format((float) $user->saldo, 0, ',', '.')
                    . '** dari pagu awal **Rp ' . number_format((float) ($user->saldo_awal ?? $user->saldo), 0, ',', '.') . '**.';
            }
            if (! empty($ctx['budget_summary'])) {
                $b = $ctx['budget_summary'];
                return "Ringkasan kas seluruh ormawa/lembaga ({$b['jumlah_lembaga']} akun):\n"
                    . '• Total Pagu Awal: **Rp ' . number_format($b['pagu'], 0, ',', '.') . "**\n"
                    . '• Terpakai & Diproses: **Rp ' . number_format($b['terpakai'], 0, ',', '.') . "**\n"
                    . '• Total Sisa Saldo: **Rp ' . number_format($b['sisa'], 0, ',', '.') . '**';
            }
            return 'Ringkasan dana tersedia pada menu Transparansi Dana sesuai kewenangan prodi/fakultas Anda.';
        }

        if (Str::contains($q, ['jadwal', 'agenda', 'mendatang', 'kegiatan', 'acara', 'ruangan', 'fasilitas', 'barang'])) {
            $tempatCount = PeminjamanTempat::whereIn('status_akhir', ['Selesai / Disetujui', 'Proses Sarpras'])->count();
            $barangCount = PeminjamanBarang::whereIn('status_akhir', ['Sedang Digunakan', 'Proses Sarpras'])->count();
            $out = ["Saat ini tercatat **{$tempatCount} pemakaian fasilitas** dan **{$barangCount} peminjaman barang** yang terjadwal."];
            if ($ctx['upcoming']->isNotEmpty()) {
                $out[] = "\nAgenda kegiatan mendatang terdekat:";
                foreach ($ctx['upcoming'] as $ag) {
                    $out[] = "• **{$ag->tanggal_mulai_kegiatan->format('d/m/Y')}** — {$ag->nama_kegiatan} ({$ag->user?->name}, {$ag->kategori_risiko})";
                }
            } else {
                $out[] = "\nBelum ada agenda kegiatan mendatang yang masuk sistem.";
            }
            return implode("\n", $out);
        }

        if (Str::contains($q, ['r1', 'r2', 'r3', 'r4', 'r5', 'satgas', 'risiko', 'mitigasi'])) {
            return "Aturan Jalur Risiko Satgas PPKPT ITG:\n"
                . "• **R1 (Rendah / Reguler):** Kegiatan rutin di dalam kampus jam kerja — langsung jalur reguler tanpa antrean Satgas.\n"
                . "• **R2 (Sedang / Notifikasi):** Acara ramai di kampus (pelantikan/festival) — langsung jalur reguler dan mengirim **notifikasi informasi otomatis** ke Satgas tanpa menunggu telaah.\n"
                . "• **R3 (Tinggi):** Kegiatan luar kampus/fisik — wajib **telaah & rekomendasi tertulis Satgas**.\n"
                . "• **R4 (Sangat Tinggi):** Menginap/malam/kaderisasi — wajib telaah mendalam Satgas + **berita acara** + pendamping institusi.\n"
                . "• **R5 (Terlarang):** Mengandung unsur B01–B22 — **diblokir otomatis** dan tidak dapat diajukan.";
        }

        if (Str::contains($q, ['alur', 'hima', 'ukm', 'sotk', 'revisi', 'prodi', 'dekan', 'sarpras', 'lpj'])) {
            return "Ringkasan Alur SKIN ITG:\n"
                . "• **HIMA (SOTK Dua Kamar):** Proposal/Proker diverifikasi hingga **Kaprodi** & **Dekanat** (plus Satgas bila R3/R4) lalu ke **Bendahara / Selesai Izin** dengan info ke BKHM & WR3; **LPJ HIMA** cukup diverifikasi **Kaprodi** & **Dekanat** hingga selesai.\n"
                . "• **Peminjaman Sarpras HIMA:** Mengajukan ke **Kaprodi** dulu sebelum diproses **Sarpras**.\n"
                . "• **UKM / BEM / BPM:** Proposal melalui **BEM** -> **BPM** -> (jika R3/R4 ke **Satgas PPKPT**) -> **BKHM** -> **WR3** -> **Bendahara**; **LPJ UKM/BEM/BPM** cukup diverifikasi sampai **BKHM**, dan **WR3** hanya menerima **pemberitahuan otomatis** tanpa asesmen.\n"
                . "• **Revisi:** Mengembalikan pengajuan ke status **Draft** agar dokumen diperbaiki; saat diajukan lagi, alur berjalan ulang dari tahap awal sesuai organisasi.";
        }

        if (Str::contains($q, ['ai', 'ollama', 'gemini', 'openai', 'server', 'itg.ac.id'])) {
            return "Mode AI aktif saat ini: **{$this->activeProviderLabel()}**.\n"
                . "Secara bawaan berjalan **100% gratis lokal** langsung membaca data SKIN ITG. Jika kampus ingin menyambungkan ke LLM seperti **Ollama** di server `itg.ac.id`, cukup ubah `SKIN_AI_PROVIDER=ollama` dan `SKIN_AI_BASE_URL` pada file `.env`.";
        }

        // Default kontekstual
        $summary = ! empty($ctx['extra_lines']) ? implode("\n", array_map(fn ($l) => "• {$l}", $ctx['extra_lines'])) : '';
        return "Saya menangkap pertanyaan tentang: *\"{$question}\"*. Berikut ringkasan kondisi akun Anda saat ini:\n{$summary}\n\n"
            . "Anda bisa menanyakan secara spesifik tentang **antrean tugas**, **saldo/anggaran**, **agenda mendatang**, **aturan HIMA vs UKM**, atau **klasifikasi Satgas R1–R5**.";
    }

    private function buildSystemPrompt(array $ctx): string
    {
        $lines = implode("\n", $ctx['extra_lines']);
        return "Anda adalah Asisten AI resmi SKIN ITG (Sistem Kemahasiswaan Institut Teknologi Garut). "
            . "Jawab singkat, akurat, ramah dalam Bahasa Indonesia berdasarkan fakta berikut saja.\n"
            . "Peran pengguna: {$ctx['role']}\n{$lines}\n"
            . "Aturan penting: HIMA disetujui sampai Dekanat (plus Satgas jika R3/R4) lalu ke Bendahara dengan info ke BKHM & WR3; "
            . "R1 reguler, R2 notifikasi saja, R3/R4 telaah Satgas, R5 blokir. JANGAN pernah mengarang angka saldo atau anggaran.";
    }

    private function callExternalLlm(string $provider, string $systemPrompt, string $userPrompt): ?string
    {
        $timeout = (int) config('services.skin_ai.timeout', 15);
        $baseUrl = rtrim((string) config('services.skin_ai.base_url', 'http://127.0.0.1:11434'), '/');
        $model = (string) config('services.skin_ai.model', 'qwen2.5:3b');
        $apiKey = (string) config('services.skin_ai.api_key', '');

        try {
            if ($provider === 'ollama') {
                $res = Http::timeout($timeout)->post("{$baseUrl}/api/chat", [
                    'model' => $model,
                    'stream' => false,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);
                return $res->successful() ? $res->json('message.content') : null;
            }

            if ($provider === 'openai' && $apiKey !== '') {
                $res = Http::timeout($timeout)
                    ->withToken($apiKey)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => $model ?: 'gpt-4o-mini',
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $userPrompt],
                        ],
                    ]);
                return $res->successful() ? $res->json('choices.0.message.content') : null;
            }

            if ($provider === 'gemini' && $apiKey !== '') {
                $geminiModel = $model ?: 'gemini-1.5-flash';
                $res = Http::timeout($timeout)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$geminiModel}:generateContent?key={$apiKey}",
                    [
                        'contents' => [[
                            'parts' => [['text' => $systemPrompt . "\n\nPertanyaan: " . $userPrompt]],
                        ]],
                    ]
                );
                return $res->successful() ? $res->json('candidates.0.content.parts.0.text') : null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    private function defaultSuggestionsForRole(string $role): array
    {
        return match ($role) {
            'satgas_ppks' => [
                'Cek antrean telaah Satgas',
                'Jelaskan bedanya R1, R2, R3, R4, R5',
                'Agenda kegiatan mendatang',
            ],
            'prodi', 'dekanat' => [
                'Cek antrean HIMA saya',
                'Jelaskan alur HIMA & Sarpras Prodi',
                'Agenda kegiatan mendatang',
            ],
            'ormawa' => [
                'Cek sisa saldo & status pengajuan saya',
                'Jelaskan alur HIMA vs UKM',
                'Apa bedanya R1, R2, dan R3?',
            ],
            default => [
                'Cek antrean verifikasi saya',
                'Ringkasan saldo kas ormawa',
                'Agenda kegiatan mendatang',
            ],
        };
    }
}
