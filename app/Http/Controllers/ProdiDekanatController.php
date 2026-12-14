<?php

namespace App\Http\Controllers;

use App\Data\FakultasProdiConfig;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanTempat;
use App\Models\Pengajuan;
use App\Models\SaldoHistori;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Models\WorkflowState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProdiDekanatController extends Controller
{
    public function monitoringKegiatan(Request $request)
    {
        $user = Auth::user();
        $role = $user->roles->first()?->name;

        $query = Pengajuan::with(['user', 'state', 'satgasRiskAssessment', 'programKerja'])
            ->whereHas('state', fn ($q) => $q->where('name', '!=', WorkflowState::DRAFT));

        if ($role === 'prodi') {
            $query->forProdiUser($user);
        } elseif ($role === 'dekanat') {
            $query->forDekanatUser($user);
        } else {
            $query->whereHas('user', fn ($uq) => $uq->where('jenis_ormawa', 'hima'));
        }

        if ($request->filled('risiko')) {
            $query->where('kategori_risiko', $request->risiko);
        }

        if ($request->filled('fase')) {
            if ($request->fase === 'selesai') {
                $query->whereHas('state', fn ($q) => $q->whereIn('name', [WorkflowState::WR3_APPROVED, WorkflowState::COMPLETED]));
            } elseif ($request->fase === 'tolak') {
                $query->whereHas('state', fn ($q) => $q->whereIn('name', [WorkflowState::REJECTED, WorkflowState::CANCELLED]));
            } elseif ($request->fase === 'proses') {
                $query->whereHas('state', fn ($q) => $q->whereNotIn('name', [WorkflowState::WR3_APPROVED, WorkflowState::COMPLETED, WorkflowState::REJECTED, WorkflowState::CANCELLED]));
            }
        }

        $pengajuans = $query->latest()->paginate(12)->withQueryString();
        $scopeTitle = $role === 'prodi'
            ? ('Program Studi ' . ($user->effectiveProdi() ?? ($user->prodi ?? '')))
            : ($role === 'dekanat' ? ($user->effectiveFakultas() ?? ($user->fakultas ?? 'Fakultas')) : 'Seluruh HIMA');

        return view('monitoring.kegiatan_hima', compact('pengajuans', 'scopeTitle'));
    }

    public function monitoringPeminjaman()
    {
        $user = Auth::user();
        $role = $user->roles->first()?->name;

        $tempatQuery = PeminjamanTempat::with(['user', 'ruangan', 'suratPermohonan']);
        $barangQuery = PeminjamanBarang::with(['user', 'suratPermohonan']);

        if ($role === 'prodi') {
            $tempatQuery->forProdiUser($user);
            $barangQuery->forProdiUser($user);
        } elseif ($role === 'dekanat') {
            $tempatQuery->forDekanatUser($user);
            $barangQuery->forDekanatUser($user);
        }

        $peminjamanTempat = $tempatQuery->latest()->paginate(10, ['*'], 'tempat_page');
        $peminjamanBarang = $barangQuery->latest()->paginate(10, ['*'], 'barang_page');

        $scopeTitle = $role === 'prodi'
            ? ('Program Studi ' . ($user->effectiveProdi() ?? ($user->prodi ?? '')))
            : ($role === 'dekanat' ? ($user->effectiveFakultas() ?? ($user->fakultas ?? 'Fakultas')) : 'Seluruh HIMA');

        return view('monitoring.peminjaman_hima', compact('peminjamanTempat', 'peminjamanBarang', 'scopeTitle'));
    }

    public function monitoringSp()
    {
        $user = Auth::user();
        $role = $user->roles->first()?->name;

        $query = SuratPeringatan::with(['target', 'creator', 'validator']);
        if ($role === 'prodi') {
            $query->forProdiUser($user);
        } elseif ($role === 'dekanat') {
            $query->forDekanatUser($user);
        }

        $suratPeringatans = $query->latest()->paginate(12);
        $scopeTitle = $role === 'prodi'
            ? ('Program Studi ' . ($user->effectiveProdi() ?? ($user->prodi ?? '')))
            : ($role === 'dekanat' ? ($user->effectiveFakultas() ?? ($user->fakultas ?? 'Fakultas')) : 'Seluruh HIMA');

        return view('monitoring.sp_hima', compact('suratPeringatans', 'scopeTitle'));
    }

    /**
     * Transparansi & Monitoring Dana HIMA binaan untuk Kaprodi dan Dekanat.
     */
    public function transparansiDana(Request $request)
    {
        $currentUser = Auth::user();
        $role = $currentUser->roles->first()?->name;
        $search = trim((string) $request->query('q', ''));

        $himaQuery = User::whereHas('roles', fn ($q) => $q->where('name', 'ormawa'))
            ->where(function ($q) {
                $q->where('jenis_ormawa', 'hima')->orWhere('name', 'like', '%HIMA%');
            });

        if ($role === 'prodi') {
            FakultasProdiConfig::applyProdiFilterToUserQuery($himaQuery, $currentUser);
        } elseif ($role === 'dekanat') {
            FakultasProdiConfig::applyDekanatFilterToUserQuery($himaQuery, $currentUser);
        }

        if ($search !== '') {
            $himaQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('prodi', 'like', "%{$search}%")
                    ->orWhere('nama_ketua', 'like', "%{$search}%");
            });
        }

        $himaUsers = $himaQuery->with(['pengajuans.dana', 'pengajuans.state'])
            ->orderBy('name')
            ->get();

        $himaList = $himaUsers->map(function (User $u) {
            $saldoAwal = (float) ($u->saldo_awal ?? 0);
            $saldoSisa = (float) ($u->saldo ?? 0);
            $terpakai = max(0, $saldoAwal - $saldoSisa);
            $persen = $saldoAwal > 0 ? round(($terpakai / $saldoAwal) * 100, 1) : 0;
            $totalCair = (float) $u->pengajuans->sum(fn ($p) => (float) ($p->dana?->nominal_cair ?? 0));
            $totalDiajukanAktif = (float) $u->pengajuans
                ->filter(fn ($p) => ! in_array($p->state?->name, [WorkflowState::DRAFT, WorkflowState::REJECTED, WorkflowState::CANCELLED], true))
                ->sum('dana_diajukan');

            return [
                'user' => $u,
                'prodi' => $u->effectiveProdi() ?? ($u->prodi ?? '-'),
                'fakultas' => $u->effectiveFakultas() ?? ($u->fakultas ?? '-'),
                'saldo_awal' => $saldoAwal,
                'saldo' => $saldoSisa,
                'terpakai' => $terpakai,
                'persen' => $persen,
                'total_pengajuan' => $u->pengajuans->count(),
                'total_diajukan_aktif' => $totalDiajukanAktif,
                'total_cair' => $totalCair,
            ];
        });

        $totalPaguAll = $himaList->sum('saldo_awal');
        $totalSisaAll = $himaList->sum('saldo');
        $totalTerpakaiAll = $himaList->sum('terpakai');
        $totalCairAll = $himaList->sum('total_cair');
        $persenSerapanAll = $totalPaguAll > 0 ? round(($totalTerpakaiAll / $totalPaguAll) * 100, 1) : 0;

        $himaIds = $himaUsers->pluck('id');
        $saldoHistori = $himaIds->isNotEmpty()
            ? SaldoHistori::with(['user', 'actor'])->whereIn('user_id', $himaIds)->latest()->take(15)->get()
            : collect();

        $scopeTitle = $role === 'prodi'
            ? ('Program Studi ' . ($currentUser->effectiveProdi() ?? ($currentUser->prodi ?? '')))
            : ($role === 'dekanat' ? ($currentUser->effectiveFakultas() ?? ($currentUser->fakultas ?? 'Fakultas')) : 'Seluruh HIMA');

        return view('monitoring.dana_hima', compact(
            'himaList',
            'totalPaguAll',
            'totalTerpakaiAll',
            'totalSisaAll',
            'totalCairAll',
            'persenSerapanAll',
            'saldoHistori',
            'scopeTitle',
            'search'
        ));
    }

    /**
     * Detail transparansi dana, pengajuan pencairan, dan mutasi saldo satu HIMA.
     */
    public function transparansiDanaDetail(User $user)
    {
        $currentUser = Auth::user();
        $role = $currentUser->roles->first()?->name;

        abort_unless($user->isHima(), 404, 'Entitas yang dipilih bukan akun Himpunan Mahasiswa (HIMA).');

        if ($role === 'prodi' && ! $currentUser->matchesProdiUser($user)) {
            abort(403, 'HIMA ini bukan berada di bawah Program Studi Anda.');
        }

        if ($role === 'dekanat' && ! $currentUser->matchesDekanatUser($user)) {
            abort(403, 'HIMA ini bukan berada di bawah Fakultas Anda.');
        }

        $saldoAwal = (float) ($user->saldo_awal ?? 0);
        $saldoSisa = (float) ($user->saldo ?? 0);
        $terpakai = max(0, $saldoAwal - $saldoSisa);
        $persen = $saldoAwal > 0 ? round(($terpakai / $saldoAwal) * 100, 1) : 0;

        $pengajuans = $user->pengajuans()
            ->with(['state', 'dana', 'programKerja'])
            ->latest('tanggal_pengajuan')
            ->paginate(10);

        $totalCair = (float) $user->pengajuans()->with('dana')->get()->sum(fn ($p) => (float) ($p->dana?->nominal_cair ?? 0));

        $saldoHistori = $user->saldoHistori()
            ->with('actor')
            ->latest()
            ->take(25)
            ->get();

        return view('monitoring.dana_hima_show', compact(
            'user',
            'saldoAwal',
            'saldoSisa',
            'terpakai',
            'persen',
            'totalCair',
            'pengajuans',
            'saldoHistori'
        ));
    }
}
