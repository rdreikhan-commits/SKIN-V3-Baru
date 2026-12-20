<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Pengajuan;
use App\Models\PeminjamanTempat;
use App\Models\PeminjamanBarang;
use App\Models\User;
use App\Models\SaldoHistori;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->roles->first()?->name;

        if ($role === 'ormawa') {
            // Calculate Total Dana Diberikan (Sum of all approved funding for this user via Pengajuan)
            $totalDanaDiberikan = \App\Models\Dana::whereHas('pengajuan', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->sum('nominal_cair');
            
            // Calculate Dana Diproses (Sum of approved funding not yet fully disbursed or in process)
            $danaDiproses = Pengajuan::where('user_id', $user->id)
                ->whereHas('state', function($q) {
                    $q->where('name', WorkflowState::TO_TREASURER); // disetujui WR3, menunggu pencairan
                })->sum('dana_diajukan');

            $stats = [
                'total_pengajuan' => Pengajuan::where('user_id', $user->id)->count(),
                'saldo' => $user->saldo,
                'total_dana' => $totalDanaDiberikan,
                'dana_diproses' => $danaDiproses,
                'sedang_proses' => Pengajuan::where('user_id', $user->id)->whereHas('state', function($q) {
                    $q->whereNotIn('name', [WorkflowState::DRAFT, WorkflowState::COMPLETED, WorkflowState::REJECTED, WorkflowState::CANCELLED]);
                })->count(),
            ];

            // Fetch data for widgets - fix column names sesuai schema
            $meetings = \App\Models\JadwalRapat::where('tanggal_rapat', '>=', now()->toDateString())
                ->orderBy('tanggal_rapat', 'asc')
                ->take(5)
                ->get();

            $facilities = \App\Models\PeminjamanTempat::with('ruangan')->where('user_id', $user->id)
                ->where('tgl_mulai', '>=', now()->toDateString())
                ->orderBy('tgl_mulai', 'asc')
                ->take(10)
                ->get();

            $menungguLpj = Pengajuan::where('user_id', $user->id)
                ->where(function ($q) use ($user) {
                    $q->whereHas('state', fn ($sq) => $sq->where('name', WorkflowState::FUNDS_DISBURSED));
                    if ($user->isHima()) {
                        $q->orWhere(function ($hq) {
                            $hq->whereHas('state', fn ($sq) => $sq->where('name', WorkflowState::WR3_APPROVED))
                                ->where('dana_diajukan', '<=', 0);
                        });
                    }
                })
                ->latest()
                ->get();

            // Surat Peringatan aktif yang ditujukan untuk ormawa ini
            $spAktif = \App\Models\SuratPeringatan::with('creator')
                ->where('target_user_id', $user->id)
                ->latest()
                ->get();

            return view('dashboard.ormawa', compact('stats', 'meetings', 'facilities', 'menungguLpj', 'spAktif'));
        }
        
        elseif ($role === 'bkhm') {
            // BKHM Dashboard khusus
            $counts = [
                'verifikasi_proposal' => Pengajuan::whereHas('state', fn($q)=>$q->where('name',WorkflowState::BPM_APPROVED))->count(),
                'verifikasi_lpj' => Pengajuan::whereHas('state', fn($q)=>$q->where('name', WorkflowState::LPJ_SUBMITTED))->count(),
                'siap_bendahara' => Pengajuan::whereHas('state', fn($q)=>$q->where('name',WorkflowState::WR3_APPROVED))
                    ->where('dana_diajukan', '>', 0)
                    ->whereHas('user', function ($uq) {
                        $uq->where(function ($x) {
                            $x->whereNull('jenis_ormawa')->orWhere('jenis_ormawa', '!=', 'hima');
                        })->whereNull('kode_prodi')->whereNull('prodi')->where('name', 'not like', '%HIMA%');
                    })
                    ->count(),
                'verifikasi_tempat' => PeminjamanTempat::whereNull('status_prodi')->where('status_bkhm','pending')->count(),
                'verifikasi_barang' => PeminjamanBarang::whereNull('status_prodi')->where('status_bkhm','pending')->count(),
                'kurasi_berita' => \App\Models\Pengumuman::pendingKurasi()->count(),
                'tiket_prestasi' => \App\Models\TiketLayanan::where('kategori', 'prestasi')->where('status', 'pending')->count(),
            ];
            $rapats = \App\Models\JadwalRapat::with('penyelenggara')->latest()->take(10)->get();
            $proposalQueue = Pengajuan::with(['user','state'])->whereHas('state', fn($q)=>$q->where('name',WorkflowState::BPM_APPROVED))->latest()->take(10)->get();
            $lpjQueue = Pengajuan::with(['user','state','dana'])->whereHas('state', fn($q)=>$q->where('name', WorkflowState::LPJ_SUBMITTED))->latest()->take(10)->get();
            $prestasiQueue = \App\Models\TiketLayanan::where('kategori', 'prestasi')->whereIn('status', ['pending', 'diverifikasi_bkhm'])->latest()->take(10)->get();
            $tempatQueue = PeminjamanTempat::with(['user','ruangan'])->whereNull('status_prodi')->where('status_bkhm','pending')->latest()->take(10)->get();
            $barangQueue = PeminjamanBarang::with('user')->whereNull('status_prodi')->where('status_bkhm','pending')->latest()->take(10)->get();
            // kalender terpadu
            $calendarTempat = PeminjamanTempat::with('ruangan')->whereIn('status_akhir',['Selesai / Disetujui','Proses Sarpras'])->get();
            $calendarBarang = PeminjamanBarang::whereIn('status_akhir',['Sedang Digunakan','Proses Sarpras'])->get();
            $saldoHistori = SaldoHistori::with(['user', 'actor'])->latest()->take(20)->get();
            $kegiatanInformasi = $this->getInformasiKegiatanPimpinan();
            return view('dashboard.bkhm', compact('counts','rapats','proposalQueue','lpjQueue','prestasiQueue','tempatQueue','barangQueue','calendarTempat','calendarBarang','saldoHistori','kegiatanInformasi'));
        }
        elseif ($role === 'bem') {
            $saldoAwal = $user->saldo_awal ?? $user->saldo;
            $terpakai = max(0, $saldoAwal - $user->saldo);
            $counts = [
                'verifikasi_proposal' => Pengajuan::whereHas('state', fn($q)=>$q->where('name',WorkflowState::SUBMITTED))->count(),
            ];
            $rapats = \App\Models\JadwalRapat::with('penyelenggara')->latest()->take(10)->get();
            $proposalQueue = Pengajuan::with(['user','state'])->whereHas('state', fn($q)=>$q->where('name',WorkflowState::SUBMITTED))->latest()->take(10)->get();
            $calendarTempat = PeminjamanTempat::with('ruangan')->whereIn('status_akhir',['Selesai / Disetujui','Proses Sarpras'])->get();
            $calendarBarang = PeminjamanBarang::whereIn('status_akhir',['Sedang Digunakan','Proses Sarpras'])->get();
            $agendaMendatang = $this->getAgendaKegiatanMendatangSemuaOrganisasi();
            return view('dashboard.bem', compact('saldoAwal','terpakai','rapats','counts','proposalQueue','calendarTempat','calendarBarang','agendaMendatang'));
        }
        elseif ($role === 'bpm') {
            $saldoAwal = $user->saldo_awal ?? $user->saldo;
            $terpakai = max(0, $saldoAwal - $user->saldo);
            $counts = [
                'verifikasi_proposal' => Pengajuan::whereHas('state', fn($q)=>$q->where('name',WorkflowState::BEM_APPROVED))->count(),
                'aspirasi_masuk' => \App\Models\TiketLayanan::where('kategori', 'aspirasi')->where('status', 'pending')->count(),
            ];
            $rapats = \App\Models\JadwalRapat::with('penyelenggara')->latest()->take(10)->get();
            $proposalQueue = Pengajuan::with(['user','state'])->whereHas('state', fn($q)=>$q->where('name',WorkflowState::BEM_APPROVED))->latest()->take(10)->get();
            $calendarTempat = PeminjamanTempat::with('ruangan')->whereIn('status_akhir',['Selesai / Disetujui','Proses Sarpras'])->get();
            $calendarBarang = PeminjamanBarang::whereIn('status_akhir',['Sedang Digunakan','Proses Sarpras'])->get();

            // Monitoring Anggaran Seluruh Organisasi Mahasiswa ITG untuk BPM
            $allOrmawaUsers = User::whereHas('roles', fn($q) => $q->whereIn('name', ['ormawa', 'bem', 'bpm']))->get();
            $totalPaguAll = $allOrmawaUsers->sum(fn($u) => (float)($u->saldo_awal ?? 0));
            $totalSisaAll = $allOrmawaUsers->sum(fn($u) => (float)($u->saldo ?? 0));
            $totalTerpakaiAll = max(0, $totalPaguAll - $totalSisaAll);
            $persenSerapanAll = $totalPaguAll > 0 ? round(($totalTerpakaiAll / $totalPaguAll) * 100, 1) : 0;

            $allOrmawaWithSaldo = $allOrmawaUsers->map(function($u) {
                $pagu = (float)($u->saldo_awal ?? 0);
                $sisa = (float)($u->saldo ?? 0);
                $used = max(0, $pagu - $sisa);
                $pct = $pagu > 0 ? round(($used / $pagu) * 100, 1) : 0;
                $tipe = 'Ormawa';
                if ($u->hasRole('bem')) $tipe = 'BEM';
                elseif ($u->hasRole('bpm')) $tipe = 'BPM';
                elseif ($u->jenis_ormawa === 'hima' || !empty($u->prodi)) $tipe = 'HIMA';
                elseif ($u->jenis_ormawa === 'ukm') $tipe = 'UKM';

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'tipe' => $tipe,
                    'saldo_awal' => $pagu,
                    'terpakai' => $used,
                    'saldo' => $sisa,
                    'persen' => $pct,
                ];
            });

            $agendaMendatang = $this->getAgendaKegiatanMendatangSemuaOrganisasi();

            return view('dashboard.bpm', compact(
                'saldoAwal','terpakai','rapats','counts','proposalQueue',
                'calendarTempat','calendarBarang','allOrmawaWithSaldo',
                'totalPaguAll','totalTerpakaiAll','totalSisaAll','persenSerapanAll',
                'agendaMendatang'
            ));
        }
        elseif ($role === 'wr3') {
            $usersWithSaldo = User::whereNotNull('saldo_awal')
                ->get()
                ->map(function($u) {
                    $terpakai = max(0, $u->saldo_awal - $u->saldo);
                    return [
                        'name' => $u->name,
                        'role' => $u->roles->first()?->name ?? 'none',
                        'saldo_awal' => $u->saldo_awal,
                        'saldo' => $u->saldo,
                        'terpakai' => $terpakai,
                    ];
                });
            
            // Group by role
            $saldoByRole = [];
            foreach ($usersWithSaldo as $u) {
                $role = $u['role'];
                if (!isset($saldoByRole[$role])) {
                    $saldoByRole[$role] = [];
                }
                $saldoByRole[$role][] = $u;
            }
            
            $rapats = \App\Models\JadwalRapat::latest()->take(10)->get();
            $proposalQueue = Pengajuan::with(['user','state'])->whereHas('state', fn($q)=>$q->where('name',WorkflowState::BKHM_APPROVED))->latest()->take(10)->get();
            $calendarTempat = PeminjamanTempat::with('ruangan')->whereIn('status_akhir',['Selesai / Disetujui','Proses Sarpras'])->get();
            $calendarBarang = PeminjamanBarang::whereIn('status_akhir',['Sedang Digunakan','Proses Sarpras'])->get();
            
            $saldoHistori = SaldoHistori::with(['user', 'actor'])->latest()->take(20)->get();
            $pendingSpCount = \App\Models\SuratPeringatan::menungguValidasi()->count();
            $pendingSpQueue = \App\Models\SuratPeringatan::with(['target', 'creator'])->menungguValidasi()->latest()->take(5)->get();
            $kegiatanInformasi = $this->getInformasiKegiatanPimpinan();

            return view('dashboard.wr3', compact('usersWithSaldo', 'saldoByRole', 'rapats', 'proposalQueue', 'calendarTempat', 'calendarBarang', 'saldoHistori', 'pendingSpCount', 'pendingSpQueue', 'kegiatanInformasi'));
        }
        
        elseif ($role === 'bendahara') {
            $siapCairQueue = Pengajuan::with('user')
                ->whereHas('state', fn($q) => $q->where('name', WorkflowState::TO_TREASURER))
                ->latest()
                ->get();

            $riwayatPencairan = \App\Models\Dana::with(['pengajuan.user'])
                ->latest('tanggal_cair')
                ->take(15)
                ->get();

            $stats = [
                'siap_cair' => $siapCairQueue->count(),
                'total_dicairkan' => \App\Models\Dana::sum('nominal_cair'),
            ];
            return view('dashboard.bendahara', compact('stats', 'siapCairQueue', 'riwayatPencairan'));
        }
        
        elseif ($role === 'sarpras') {
            $stats = [
                'peminjaman_ruangan' => PeminjamanTempat::whereMonth('created_at', date('m'))->count(),
                'peminjaman_barang' => PeminjamanBarang::whereMonth('created_at', date('m'))->count(),
            ];

            $antrianTempat = PeminjamanTempat::with(['user', 'ruangan'])
                ->where('status_sarpras', 'pending')
                ->where(function ($q) {
                    $q->where('status_prodi', 'disetujui')
                        ->orWhere(fn ($sub) => $sub->whereNull('status_prodi')->where('status_bkhm', 'disetujui'));
                })
                ->latest()
                ->take(5)
                ->get();

            $antrianBarang = PeminjamanBarang::with('user')
                ->where('status_sarpras', 'pending')
                ->where(function ($q) {
                    $q->where('status_prodi', 'disetujui')
                        ->orWhere(fn ($sub) => $sub->whereNull('status_prodi')->where('status_bkhm', 'disetujui'));
                })
                ->latest()
                ->take(5)
                ->get();

            return view('dashboard.sarpras', compact('stats', 'antrianTempat', 'antrianBarang'));
        }

        elseif ($role === 'satgas_ppks') {
            $nonDraftScope = fn ($q) => $q->whereHas('state', fn ($s) => $s->whereNotIn('name', [
                WorkflowState::DRAFT,
                WorkflowState::CANCELLED,
                WorkflowState::REJECTED,
            ]));

            $antrianTelaah = Pengajuan::with(['user', 'state', 'satgasRiskAssessment'])
                ->whereHas('state', fn ($q) => $q->where('name', WorkflowState::PPKS_REVIEW))
                ->latest()
                ->take(10)
                ->get();

            $kegiatanInformasi = Pengajuan::with(['user', 'state', 'satgasRiskAssessment'])
                ->where('jenis_pengajuan', '!=', 'pengadaan_barang')
                ->whereIn('kategori_risiko', ['R1', 'R2'])
                ->where($nonDraftScope)
                ->latest()
                ->take(15)
                ->get();

            $stats = [
                'antrian_verifikasi' => Pengajuan::whereHas('state', fn($q) => $q->where('name', WorkflowState::PPKS_REVIEW))->count(),
                'total_disetujui' => Pengajuan::whereNotNull('verified_ppks_at')->whereMonth('verified_ppks_at', date('m'))->count(),
                'total_info_r2' => Pengajuan::where('jenis_pengajuan', '!=', 'pengadaan_barang')
                    ->where('kategori_risiko', 'R2')
                    ->where($nonDraftScope)
                    ->count(),
                'total_info_r1' => Pengajuan::where('jenis_pengajuan', '!=', 'pengadaan_barang')
                    ->where('kategori_risiko', 'R1')
                    ->where($nonDraftScope)
                    ->count(),
            ];
            return view('dashboard.satgas', compact('stats', 'antrianTelaah', 'kegiatanInformasi'));
        }

        elseif (in_array($role, ['prodi', 'dekanat'], true)) {
            $user = Auth::user();
            $isProdi = $role === 'prodi';
            $targetStates = $isProdi
                ? [WorkflowState::PRODI_REVIEW, WorkflowState::LPJ_PRODI_REVIEW]
                : [WorkflowState::DEKANAT_REVIEW, WorkflowState::LPJ_DEKANAT_REVIEW];
            $verifiedColumn = $isProdi ? 'verified_prodi_at' : 'verified_dekanat_at';

            $proposalBase = Pengajuan::whereHas('state', fn($q) => $q->whereIn('name', $targetStates));
            $approvedBase = Pengajuan::whereNotNull($verifiedColumn)->whereMonth($verifiedColumn, date('m'));
            $himaQuery = User::whereHas('roles', fn ($q) => $q->where('name', 'ormawa'))
                ->where(function ($q) {
                    $q->where('jenis_ormawa', 'hima')->orWhere('name', 'like', '%HIMA%');
                });
            $prokerBase = \App\Models\ProgramKerja::query();
            $lpjBase = Pengajuan::whereHas('state', fn ($q) => $q->whereIn('name', [
                'funds_disbursed',
                'lpj_prodi_review',
                'lpj_dekanat_review',
                'lpj_submitted',
                'lpj_wr3_review',
                'completed',
            ]));
            $prestasiBase = \App\Models\Prestasi::query();
            $agendaBase = Pengajuan::with(['user', 'state'])
                ->whereNotNull('tanggal_mulai_kegiatan')
                ->where('tanggal_mulai_kegiatan', '>=', now()->toDateString());

            if ($isProdi) {
                $proposalBase->forProdiUser($user);
                $approvedBase->forProdiUser($user);
                \App\Data\FakultasProdiConfig::applyProdiFilterToUserQuery($himaQuery, $user);
                $prokerBase->forProdiUser($user);
                $lpjBase->forProdiUser($user);
                $prestasiBase->forProdiUser($user);
                $agendaBase->forProdiUser($user);

                $antrianTempatHima = PeminjamanTempat::with(['user', 'ruangan'])->where('status_prodi', 'pending')->forProdiUser($user)->latest()->get();
                $antrianBarangHima = PeminjamanBarang::with('user')->where('status_prodi', 'pending')->forProdiUser($user)->latest()->get();
            } else {
                $proposalBase->forDekanatUser($user);
                $approvedBase->forDekanatUser($user);
                \App\Data\FakultasProdiConfig::applyDekanatFilterToUserQuery($himaQuery, $user);
                $prokerBase->forDekanatUser($user);
                $lpjBase->forDekanatUser($user);
                $prestasiBase->forDekanatUser($user);
                $agendaBase->forDekanatUser($user);

                $antrianTempatHima = PeminjamanTempat::with(['user', 'ruangan'])->forDekanatUser($user)->latest()->take(5)->get();
                $antrianBarangHima = PeminjamanBarang::with('user')->forDekanatUser($user)->latest()->take(5)->get();
            }

            $antrianProposal = (clone $proposalBase)->with(['user', 'state', 'satgasRiskAssessment'])->latest()->take(8)->get();
            $himaBinaan = $himaQuery->orderBy('name')->get();
            $jadwalKegiatanHima = $agendaBase->orderBy('tanggal_mulai_kegiatan')->take(8)->get();
            $jadwalKuliahAktif = \App\Models\JadwalKuliah::with('ruangan')->where('aktif', true)->orderBy('hari')->orderBy('jam_mulai')->take(10)->get();

            $totalPaguHima = (float) $himaBinaan->sum(fn ($u) => (float) ($u->saldo_awal ?? 0));
            $totalSisaHima = (float) $himaBinaan->sum(fn ($u) => (float) ($u->saldo ?? 0));
            $totalTerpakaiHima = max(0, $totalPaguHima - $totalSisaHima);

            $stats = [
                'antrian_verifikasi' => $proposalBase->count(),
                'total_disetujui' => $approvedBase->count(),
                'antrian_sarpras' => $isProdi ? ($antrianTempatHima->count() + $antrianBarangHima->count()) : 0,
                'proker_menunggu' => (clone $prokerBase)->where('status_prodi', 'menunggu')->count(),
                'total_proker' => (clone $prokerBase)->count(),
                'total_lpj' => $lpjBase->count(),
                'total_prestasi' => $prestasiBase->count(),
                'total_pagu_hima' => $totalPaguHima,
                'total_terpakai_hima' => $totalTerpakaiHima,
                'total_sisa_hima' => $totalSisaHima,
            ];

            $scopeTitle = $isProdi
                ? ('Program Studi ' . ($user->effectiveProdi() ?? ($user->prodi ?? '-')) . ($user->effectiveFakultas() ? ' — ' . $user->effectiveFakultas() : ''))
                : ($user->effectiveFakultas() ?? ($user->fakultas ?? 'Fakultas ITG'));

            return view('dashboard.prodi_dekanat', compact(
                'isProdi',
                'scopeTitle',
                'stats',
                'himaBinaan',
                'antrianProposal',
                'antrianTempatHima',
                'antrianBarangHima',
                'jadwalKegiatanHima',
                'jadwalKuliahAktif'
            ));
        }

        elseif ($role === 'admin') {
            $stats = [
                'total_users' => User::count(),
            ];
            return view('dashboard.admin', compact('stats'));
        }

        // Fallback default
        return view('dashboard');
    }

    /**
     * Daftar kegiatan informasional untuk pimpinan (BKHM & WR3):
     * - Kegiatan HIMA yang sudah disetujui Dekanat (tembusan otomatis tanpa verifikasi BKHM/WR3)
     * - Kegiatan Ormawa jalur Reguler (R1) & Notifikasi Otomatis (R2)
     */
    private function getInformasiKegiatanPimpinan()
    {
        return Pengajuan::with(['user', 'state', 'satgasRiskAssessment'])
            ->whereHas('state', fn ($s) => $s->whereNotIn('name', [
                WorkflowState::DRAFT,
                WorkflowState::CANCELLED,
                WorkflowState::REJECTED,
            ]))
            ->where(function ($q) {
                $q->whereNotNull('verified_dekanat_at')
                    ->orWhere(function ($sub) {
                        $sub->where('jenis_pengajuan', '!=', 'pengadaan_barang')
                            ->whereIn('kategori_risiko', ['R1', 'R2']);
                    });
            })
            ->latest()
            ->take(20)
            ->get();
    }

    /**
     * Agenda kegiatan mendatang lintas seluruh organisasi (HIMA, UKM, BEM, BPM).
     */
    private function getAgendaKegiatanMendatangSemuaOrganisasi()
    {
        return Pengajuan::with(['user', 'state', 'satgasRiskAssessment'])
            ->whereHas('state', fn ($s) => $s->whereNotIn('name', [
                WorkflowState::DRAFT,
                WorkflowState::CANCELLED,
                WorkflowState::REJECTED,
            ]))
            ->whereNotNull('tanggal_mulai_kegiatan')
            ->where('tanggal_mulai_kegiatan', '>=', now()->toDateString())
            ->orderBy('tanggal_mulai_kegiatan', 'asc')
            ->take(12)
            ->get();
    }
}
