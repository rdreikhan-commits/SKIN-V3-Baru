<?php

namespace App\Http\Controllers;

use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgramKerjaController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Fitur Himpunan dapat diatur aktif/nonaktif oleh BKHM
        if ($user->isHima() && !\App\Models\HimaFiturSetting::isAktif('proker')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Program Kerja saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.')
                ->with('warning', 'Fitur Program Kerja saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.');
        }

        if ($user->hasRole('bpm') || $user->hasRole('admin') || $user->hasRole('bkhm')) {
            $prokers = ProgramKerja::with(['user', 'prodi'])->withCount('pengajuans')->latest()->paginate(10);
        } elseif ($user->hasRole('prodi')) {
            $prokers = ProgramKerja::forProdiUser($user)->with(['user', 'prodi'])->withCount('pengajuans')->latest()->paginate(10);
        } elseif ($user->hasRole('dekanat')) {
            $prokers = ProgramKerja::forDekanatUser($user)->with(['user', 'prodi'])->withCount('pengajuans')->latest()->paginate(10);
        } else {
            $prokers = ProgramKerja::with(['user', 'prodi'])->where('user_id', $user->id)->withCount('pengajuans')->latest()->paginate(10);
        }
        return view('proker.index', compact('prokers'));
    }

    public function create()
    {
        if (Auth::user()->isHima() && !\App\Models\HimaFiturSetting::isAktif('proker')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Program Kerja saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.')
                ->with('warning', 'Fitur Program Kerja saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.');
        }

        return view('proker.create');
    }

    public function store(Request $request)
    {
        if (Auth::user()->isHima() && !\App\Models\HimaFiturSetting::isAktif('proker')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur Program Kerja saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.')
                ->with('warning', 'Fitur Program Kerja saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.');
        }

        $request->validate([
            'nama_proker' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'rencana_pelaksanaan' => 'required|date',
        ]);

        // FR-005: Validasi duplikasi proker per periode/tanggal untuk pengguna yang sama
        $exists = ProgramKerja::where('user_id', Auth::id())
            ->where('nama_proker', $request->nama_proker)
            ->whereDate('rencana_pelaksanaan', $request->rencana_pelaksanaan)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Program kerja dengan nama dan tanggal pelaksanaan yang sama sudah terdaftar.');
        }

        $user = Auth::user();
        $isHima = $user->isHima();

        $proker = ProgramKerja::create([
            'user_id' => $user->id,
            'nama_proker' => $request->nama_proker,
            'deskripsi' => $request->deskripsi,
            'rencana_pelaksanaan' => $request->rencana_pelaksanaan,
            'status' => 'rencana',
            'status_prodi' => $isHima ? 'menunggu' : 'tidak_perlu',
        ]);

        if ($isHima) {
            \App\Services\NotifikasiService::kirimKeProdiPengusul(
                $user,
                'Program Kerja HIMA baru dari ' . $user->name . ': "' . $proker->nama_proker . '" menunggu ACC Kaprodi.'
            );
        }

        return redirect()->route('proker.index')->with('success', 'Program kerja berhasil diajukan.');
    }

    /**
     * Persetujuan (ACC) / Arahan Revisi Program Kerja HIMA oleh Kaprodi.
     */
    public function accProdi(Request $request, ProgramKerja $proker)
    {
        $user = Auth::user();
        abort_unless($user->hasAnyRole(['prodi', 'admin']), 403, 'Aksi tidak diizinkan.');

        if ($user->hasRole('prodi') && ! $user->matchesProdiUser($proker->user)) {
            abort(403, 'Program Kerja ini bukan berasal dari HIMA Program Studi Anda.');
        }

        $validated = $request->validate([
            'status_prodi' => 'required|in:disetujui,ditolak',
            'catatan_prodi' => 'nullable|string|max:2000',
        ]);

        $catatan = $validated['catatan_prodi'] ?? null;

        $proker->update([
            'status_prodi' => $validated['status_prodi'],
            'catatan_prodi' => $catatan ?? $proker->catatan_prodi,
            'prodi_id' => $user->id,
            'disetujui_prodi_at' => $validated['status_prodi'] === 'disetujui' ? now() : null,
        ]);

        $label = $validated['status_prodi'] === 'disetujui' ? 'di-ACC oleh Kaprodi' : 'diminta revisi oleh Kaprodi';
        \App\Services\NotifikasiService::kirim(
            $proker->user_id,
            'Program Kerja "' . $proker->nama_proker . '" telah ' . $label . (!empty($catatan) ? '. Catatan: ' . $catatan : '.')
        );

        return redirect()->route('proker.index')->with('success', 'Status persetujuan Program Kerja berhasil diperbarui.');
    }

    public function update(Request $request, ProgramKerja $proker)
    {
        $request->validate([
            'status' => 'required|in:rencana,proses,terlaksana,kendala',
            'catatan_bpm' => 'nullable|string',
        ]);

        $proker->update([
            'status' => $request->status,
            'catatan_bpm' => $request->catatan_bpm,
        ]);

        return redirect()->route('proker.index')->with('success', 'Program kerja berhasil diperbarui.');
    }
}
