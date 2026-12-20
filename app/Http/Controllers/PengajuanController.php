<?php

namespace App\Http\Controllers;

use App\Data\SatgasMatrixConfig;
use App\Models\Konfigurasi;
use App\Models\Pengajuan;
use App\Models\ProgramKerja;
use App\Models\ProposalOtomatis;
use App\Models\WorkflowState;
use App\Models\HistoriStatus;
use App\Services\SatgasRiskEngine;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class PengajuanController extends Controller
{
    public function index(Request $request)
    {
        $query = Auth::user()->hasRole('admin')
            ? Pengajuan::with(['state', 'programKerja'])
            : Pengajuan::where('user_id', Auth::id())->with(['state', 'programKerja']);

        // Filter status
        if ($request->has('status') && $request->status !== '') {
            $query->whereHas('state', function ($q) use ($request) {
                $q->where('name', $request->status);
            });
        }

        // Search keyword (nama kegiatan)
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where('nama_kegiatan', 'like', "%{$keyword}%");
        }

        $pengajuans = $query->latest()->paginate(10)->withQueryString();
        $states = WorkflowState::orderBy('order_num')->get();
            
        return view('pengajuan.index', compact('pengajuans', 'states'));
    }

    public function create(Request $request)
    {
        $blocking = Pengajuan::where('user_id', Auth::id())
            ->whereHas('state', fn($q)=>$q->whereNotIn('name', [WorkflowState::DRAFT, WorkflowState::COMPLETED, WorkflowState::CANCELLED, WorkflowState::REJECTED]))
            ->with('state')
            ->latest()
            ->first();
        $prokers = ProgramKerja::where('user_id', Auth::id())->orderBy('nama_proker')->get();

        $fromProposal = null;
        if ($request->filled('proposal_id')) {
            $fromProposal = ProposalOtomatis::where('user_id', Auth::id())->with('rab')->find($request->proposal_id);
        }

        $satgasConfig = $this->getSatgasFormConfig();

        return view('pengajuan.create', compact('blocking', 'prokers', 'fromProposal', 'satgasConfig'));
    }

    public function store(Request $request, SatgasRiskEngine $satgasEngine)
    {
        $blocking = Pengajuan::where('user_id', Auth::id())
            ->whereHas('state', fn($q)=>$q->whereNotIn('name', [WorkflowState::DRAFT, WorkflowState::COMPLETED, WorkflowState::CANCELLED, WorkflowState::REJECTED]))
            ->with('state')->latest()->first();
        if ($blocking) {
            return redirect()->route('pengajuan.index')->with('error', 'Pengajuan ditangguhkan: masih ada '.$blocking->nama_kegiatan.' ('.$blocking->state->label.') yang belum selesai.');
        }

        $jenisPengajuan = $request->input('jenis_pengajuan', 'kegiatan');
        $minDana = $jenisPengajuan === 'kegiatan' ? 0 : 1;

        $validated = $request->validate([
            'jenis_pengajuan' => 'nullable|string|in:kegiatan,pengadaan_barang,pendanaan_lomba',
            'perlu_satgas_ppks' => 'nullable|boolean',
            'nama_kegiatan' => 'required|string|max:255',
            'dana_diajukan' => "required|numeric|min:{$minDana}",
            'tanggal_pengajuan' => 'required|date',
            'tanggal_mulai_kegiatan' => 'nullable|date',
            'tanggal_selesai_kegiatan' => 'nullable|date|after_or_equal:tanggal_mulai_kegiatan',
            'program_kerja_id' => 'nullable|exists:program_kerjas,id',
            'file_proposal' => 'required|file|mimes:pdf|mimetypes:application/pdf|max:5120', // SEC-02: validasi ekstensi + MIME
            'file_pakta_ppks' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_izin_orang_tua' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_sop_kegiatan' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_tanggap_darurat' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_kelayakan_fasilitas' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_mitigasi' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_surat_tugas_pendamping' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'kategori_kegiatan' => 'nullable|string|in:dalam_kampus,luar_kampus,menginap',
            'kontak_pic_ppks' => 'nullable|string|max:100',
            'satgas' => 'nullable|array',
        ]);

        // BR-04: nominal pengajuan tidak boleh melebihi sisa saldo pengaju (untuk non-izin nol).
        if ((float) $validated['dana_diajukan'] > 0) {
            if ($error = $this->validasiBatasSaldo((float) $validated['dana_diajukan'])) {
                return back()->withInput()->withErrors(['dana_diajukan' => $error]);
            }
        }

        // SEC-01: simpan di disk privat (bukan public)
        $fileProposal = $request->file('file_proposal');
        $filename = time() . '_' . Str::slug(pathinfo($fileProposal->getClientOriginalName(), PATHINFO_FILENAME)) . '.pdf';
        $path = $fileProposal->storeAs('proposals', $filename, 'local');

        $pathPakta = null;
        if ($request->hasFile('file_pakta_ppks')) {
            $filePakta = $request->file('file_pakta_ppks');
            $filenamePakta = time() . '_pakta_' . Str::slug(pathinfo($filePakta->getClientOriginalName(), PATHINFO_FILENAME)) . '.pdf';
            $pathPakta = $filePakta->storeAs('pakta_ppks', $filenamePakta, 'local');
        }

        $draftState = WorkflowState::where('name', 'draft')->first();

        $pengajuan = Pengajuan::create([
            'user_id' => Auth::id(),
            'jenis_pengajuan' => $validated['jenis_pengajuan'] ?? 'kegiatan',
            'perlu_satgas_ppks' => $request->boolean('perlu_satgas_ppks'),
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'dana_diajukan' => $validated['dana_diajukan'],
            'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
            'tanggal_mulai_kegiatan' => $validated['tanggal_mulai_kegiatan'] ?? null,
            'tanggal_selesai_kegiatan' => $validated['tanggal_selesai_kegiatan'] ?? null,
            'program_kerja_id' => $validated['program_kerja_id'] ?? null,
            'file_proposal' => $path,
            'file_pakta_ppks' => $pathPakta,
            'kategori_kegiatan' => $validated['kategori_kegiatan'] ?? 'dalam_kampus',
            'kontak_pic_ppks' => $validated['kontak_pic_ppks'] ?? null,
            'workflow_state_id' => $draftState->id,
            'unique_code' => strtoupper(Str::random(10)),
        ]);

        // Simpan dan kalkulasi Matriks Risiko Satgas PPKPT (kecuali barang murni tanpa kegiatan)
        if ($pengajuan->jenis_pengajuan !== 'pengadaan_barang' && $request->has('satgas')) {
            $satgasPayload = $this->buildSatgasPayloadFromRequest($request, $pengajuan, $pathPakta);
            $assessment = $satgasEngine->evaluateAndPersist($pengajuan, $satgasPayload, false);

            // Sinkronkan kategori_kegiatan dan kontak_pic_ppks ringkas dari form risiko jika diisi
            $pengajuan->update([
                'kategori_kegiatan' => $this->deriveLegacyKategori($satgasPayload),
                'kontak_pic_ppks' => $satgasPayload['identitas']['kontak'] ?? $pengajuan->kontak_pic_ppks,
            ]);
        }

        HistoriStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => Auth::id(),
            'workflow_state_id' => $draftState->id,
            'catatan' => 'Pengajuan draft dibuat'
        ]);

        return redirect()->route('pengajuan.index')->with('success', 'Pengajuan berhasil dibuat sebagai Draft.');
    }

    public function show(Pengajuan $pengajuan)
    {
        $user = Auth::user();
        if (! $pengajuan->canBeAccessedBy($user, ['admin', 'bkhm', 'wr3', 'bem', 'bpm', 'prodi', 'dekanat', 'satgas_ppks'])) {
            abort(403);
        }

        $pengajuan->load(['state', 'histori.user', 'histori.state', 'programKerja', 'tandaTanganDigitals', 'satgasRiskAssessment.penelaah', 'user']);
        return view('pengajuan.show', compact('pengajuan'));
    }

    public function edit(Pengajuan $pengajuan)
    {
        if ($pengajuan->user_id !== Auth::id()) {
            abort(403);
        }

        // Hanya bisa diedit jika statusnya 'draft' atau 'rejected' (revisi)
        if (!in_array($pengajuan->state->name, ['draft', 'rejected'])) {
            return redirect()->route('pengajuan.index')->with('error', 'Hanya pengajuan Draft atau Revisi yang dapat diedit.');
        }

        $pengajuan->load('satgasRiskAssessment');
        $prokers = ProgramKerja::where('user_id', Auth::id())->orderBy('nama_proker')->get();
        $satgasConfig = $this->getSatgasFormConfig();
        return view('pengajuan.edit', compact('pengajuan', 'prokers', 'satgasConfig'));
    }

    public function update(Request $request, Pengajuan $pengajuan, SatgasRiskEngine $satgasEngine)
    {
        if ($pengajuan->user_id !== Auth::id()) {
            abort(403);
        }

        if (!in_array($pengajuan->state->name, ['draft', 'rejected'])) {
            return redirect()->route('pengajuan.index')->with('error', 'Pengajuan tidak dapat diedit pada status ini.');
        }

        $jenisPengajuan = $request->input('jenis_pengajuan', $pengajuan->jenis_pengajuan ?? 'kegiatan');
        $minDana = $jenisPengajuan === 'kegiatan' ? 0 : 1;

        $validated = $request->validate([
            'jenis_pengajuan' => 'nullable|string|in:kegiatan,pengadaan_barang,pendanaan_lomba',
            'perlu_satgas_ppks' => 'nullable|boolean',
            'nama_kegiatan' => 'required|string|max:255',
            'dana_diajukan' => "required|numeric|min:{$minDana}",
            'tanggal_pengajuan' => 'required|date',
            'tanggal_mulai_kegiatan' => 'nullable|date',
            'tanggal_selesai_kegiatan' => 'nullable|date|after_or_equal:tanggal_mulai_kegiatan',
            'program_kerja_id' => 'nullable|exists:program_kerjas,id',
            'file_proposal' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120', // SEC-02
            'file_pakta_ppks' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_izin_orang_tua' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_sop_kegiatan' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_tanggap_darurat' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_kelayakan_fasilitas' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_mitigasi' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'file_surat_tugas_pendamping' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
            'kategori_kegiatan' => 'nullable|string|in:dalam_kampus,luar_kampus,menginap',
            'kontak_pic_ppks' => 'nullable|string|max:100',
            'satgas' => 'nullable|array',
        ]);

        // BR-04: nominal pengajuan tidak boleh melebihi sisa saldo pengaju.
        if ((float) $validated['dana_diajukan'] > 0) {
            if ($error = $this->validasiBatasSaldo((float) $validated['dana_diajukan'])) {
                return back()->withInput()->withErrors(['dana_diajukan' => $error]);
            }
        }

        $dataToUpdate = [
            'jenis_pengajuan' => $validated['jenis_pengajuan'] ?? ($pengajuan->jenis_pengajuan ?? 'kegiatan'),
            'perlu_satgas_ppks' => $request->boolean('perlu_satgas_ppks'),
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'dana_diajukan' => $validated['dana_diajukan'],
            'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
            'tanggal_mulai_kegiatan' => $validated['tanggal_mulai_kegiatan'] ?? null,
            'tanggal_selesai_kegiatan' => $validated['tanggal_selesai_kegiatan'] ?? null,
            'program_kerja_id' => $validated['program_kerja_id'] ?? null,
            'kategori_kegiatan' => $validated['kategori_kegiatan'] ?? ($pengajuan->kategori_kegiatan ?? 'dalam_kampus'),
            'kontak_pic_ppks' => $validated['kontak_pic_ppks'] ?? $pengajuan->kontak_pic_ppks,
        ];

        if ($request->hasFile('file_proposal')) {
            // Hapus file lama
            if ($pengajuan->file_proposal && Storage::disk('local')->exists($pengajuan->file_proposal)) {
                Storage::disk('local')->delete($pengajuan->file_proposal);
            }

            // SEC-01: simpan di disk privat
            $fileProposal = $request->file('file_proposal');
            $filename = time() . '_' . Str::slug(pathinfo($fileProposal->getClientOriginalName(), PATHINFO_FILENAME)) . '.pdf';
            $dataToUpdate['file_proposal'] = $fileProposal->storeAs('proposals', $filename, 'local');
        }

        if ($request->hasFile('file_pakta_ppks')) {
            if ($pengajuan->file_pakta_ppks && Storage::disk('local')->exists($pengajuan->file_pakta_ppks)) {
                Storage::disk('local')->delete($pengajuan->file_pakta_ppks);
            }

            $filePakta = $request->file('file_pakta_ppks');
            $filenamePakta = time() . '_pakta_' . Str::slug(pathinfo($filePakta->getClientOriginalName(), PATHINFO_FILENAME)) . '.pdf';
            $dataToUpdate['file_pakta_ppks'] = $filePakta->storeAs('pakta_ppks', $filenamePakta, 'local');
        }

        // Jika statusnya 'rejected', kembalikan ke 'draft'
        if ($pengajuan->state->name === 'rejected') {
            $draftState = WorkflowState::where('name', 'draft')->first();
            $dataToUpdate['workflow_state_id'] = $draftState->id;
            
            HistoriStatus::create([
                'pengajuan_id' => $pengajuan->id,
                'user_id' => Auth::id(),
                'workflow_state_id' => $draftState->id,
                'catatan' => 'Ormawa melakukan revisi dokumen.'
            ]);
        }

        $pengajuan->update($dataToUpdate);

        if ($pengajuan->jenis_pengajuan !== 'pengadaan_barang' && $request->has('satgas')) {
            $satgasPayload = $this->buildSatgasPayloadFromRequest($request, $pengajuan->fresh(), $dataToUpdate['file_pakta_ppks'] ?? $pengajuan->file_pakta_ppks);
            $satgasEngine->evaluateAndPersist($pengajuan->fresh(), $satgasPayload, false);

            $pengajuan->update([
                'kategori_kegiatan' => $this->deriveLegacyKategori($satgasPayload),
                'kontak_pic_ppks' => $satgasPayload['identitas']['kontak'] ?? $pengajuan->kontak_pic_ppks,
            ]);
        }

        return redirect()->route('pengajuan.show', $pengajuan)->with('success', 'Data pengajuan berhasil diperbarui.');
    }

    public function ajukan(Pengajuan $pengajuan, SatgasRiskEngine $satgasEngine)
    {
        if ($pengajuan->user_id !== Auth::id()) {
            abort(403);
        }

        $otherBlocking = Pengajuan::where('user_id', Auth::id())->where('id','!=',$pengajuan->id)
            ->whereHas('state', fn($q)=>$q->whereNotIn('name', [WorkflowState::DRAFT, WorkflowState::COMPLETED, WorkflowState::CANCELLED, WorkflowState::REJECTED]))->with('state')->latest()->first();
        if ($otherBlocking) {
            return back()->with('error', 'Pengajuan ditangguhkan: masih ada '.$otherBlocking->nama_kegiatan.' ('.$otherBlocking->state->label.') yang belum selesai.');
        }

        $draftState = WorkflowState::where('name', 'draft')->first();
        if ($pengajuan->workflow_state_id !== $draftState->id) {
            return back()->with('error', 'Hanya pengajuan berstatus draft yang bisa diajukan.');
        }

        // Validasi kelayakan risiko Satgas PPKPT sebelum pengiriman (jika form risiko diisi)
        $assessment = $pengajuan->satgasRiskAssessment;
        if ($assessment && $pengajuan->jenis_pengajuan !== 'pengadaan_barang') {
            $assessment = $satgasEngine->evaluateAndPersist($pengajuan, [
                'identitas' => $assessment->identitas_json ?? [],
                'waktu' => $assessment->waktu_json ?? [],
                'lokasi' => $assessment->lokasi_json ?? [],
                'peserta' => $assessment->peserta_json ?? [],
                'pendamping' => $assessment->pendamping_json ?? [],
                'transportasi' => $assessment->transportasi_json ?? [],
                'mitra' => $assessment->mitra_json ?? [],
                'menginap' => $assessment->menginap_json ?? [],
                'kode_j' => $assessment->kode_j ?? [],
                'kode_t' => $assessment->kode_t ?? [],
                'kode_l' => $assessment->kode_l ?? [],
                'kode_f' => $assessment->kode_f ?? [],
                'kode_ps' => $assessment->kode_ps ?? [],
                'kode_rk' => $assessment->kode_rk ?? [],
                'kode_tr' => $assessment->kode_tr ?? [],
                'kode_in' => $assessment->kode_in ?? [],
                'kode_e' => $assessment->kode_e ?? [],
                'jawaban_b' => $assessment->jawaban_b ?? [],
                'uraian_j99' => $assessment->uraian_j99,
                'uraian_f99' => $assessment->uraian_f99,
                'dokumen_files' => $assessment->dokumen_files ?? [],
                'has_file_pakta_ppks' => ! empty($pengajuan->file_pakta_ppks) || ! empty(($assessment->dokumen_files ?? [])['file_pakta_ppks']),
                'has_digital_pakta' => ! empty(($assessment->identitas_json ?? [])['pakta_digital_otomatis'])
                    && ! empty($assessment->pernyataan_ketua_org['disetujui'])
                    && ! empty($assessment->pernyataan_ketua_pelaksana['disetujui']),
                'pernyataan_ketua_org' => $assessment->pernyataan_ketua_org ?? [],
                'pernyataan_ketua_pelaksana' => $assessment->pernyataan_ketua_pelaksana ?? [],
                'has_file_izin_orang_tua' => ! empty(($assessment->dokumen_files ?? [])['file_izin_orang_tua']),
            ], true);

            if ($assessment->isBlocked()) {
                return back()->with('error', 'Pengajuan DIBLOKIR (Kategori R5 Terlarang): kegiatan mengandung unsur terlarang/kekerasan sehingga tidak dapat diajukan sampai unsur tersebut dihapus.');
            }

            if ($assessment->isHeld()) {
                $detailTahan = implode(' ', array_slice($assessment->alasan_tahan ?? [], 0, 3));
                return back()->with('error', 'Pengajuan DITAHAN (Kelengkapan/Kontrol): ' . ($detailTahan ?: 'Lengkapi data atau kontrol pendamping/dokumen yang dipersyaratkan.'));
            }

            if (empty($assessment->pernyataan_ketua_org['disetujui']) || empty($assessment->pernyataan_ketua_pelaksana['disetujui'])) {
                return back()->with('error', 'Pernyataan digital Ketua Organisasi dan Ketua Pelaksana wajib disetujui pada formulir Identifikasi Risiko sebelum mengajukan.');
            }
        }

        // BR-13 & SOTK Dua Kamar:
        // - HIMA (kegiatan) -> Kaprodi (prodi_review) -> Dekanat -> (Satgas bila R3/R4) -> BKHM & WR3 (Mengetahui)
        // - UKM (non-HIMA)  -> BEM (submitted) -> BPM -> (Satgas bila R3/R4) -> BKHM -> WR3
        // - BEM             -> BPM (bem_approved)
        // - BPM             -> Satgas PPKPT (ppks_review) atau BKHM (bpm_approved)
        $isRevisi = (bool) $pengajuan->rejected_from_state_id;

        $user = Auth::user();
        $role = $user->roles->first()->name;

        if ($user->isHima() && $pengajuan->isKegiatan()) {
            $targetStateName = WorkflowState::PRODI_REVIEW;
            $flashMessage = $isRevisi ? 'Revisi berhasil diajukan kembali ke Kaprodi (alur SOTK Dua Kamar di-reset ke awal).' : 'Pengajuan izin kegiatan HIMA berhasil dikirim ke Kaprodi (SOTK Dua Kamar).';
        } elseif ($role === 'bem') {
            $targetStateName = 'bem_approved';
            $flashMessage = $isRevisi ? 'Revisi berhasil diajukan kembali ke BPM (alur di-reset ke awal).' : 'Pengajuan berhasil dikirim ke BPM.';
        } elseif ($role === 'bpm') {
            if ($pengajuan->isBypassPpks()) {
                $targetStateName = 'bpm_approved';
                $flashMessage = $isRevisi ? 'Revisi permohonan dana berhasil diajukan kembali ke BKHM.' : 'Permohonan berhasil dikirim langsung ke BKHM (Bypass Satgas PPKPT).';
            } else {
                $targetStateName = 'ppks_review';
                $flashMessage = $isRevisi ? 'Revisi berhasil diajukan kembali ke Satgas PPKS (alur di-reset ke awal).' : 'Pengajuan berhasil dikirim ke Satgas PPKS.';
            }
        } else {
            $targetStateName = 'submitted';
            $flashMessage = $isRevisi ? 'Revisi berhasil diajukan kembali ke BEM (alur di-reset ke awal).' : 'Pengajuan berhasil dikirim ke BEM.';
        }

        $targetState = WorkflowState::where('name', $targetStateName)->first();

        $pengajuan->update([
            'workflow_state_id' => $targetState->id,
            'rejected_from_state_id' => null,
        ]);

        HistoriStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => Auth::id(),
            'workflow_state_id' => $targetState->id,
            'catatan' => $isRevisi ? 'Revisi diajukan kembali (alur di-reset ke tahap awal): ' . $targetState->label : 'Pengajuan disubmit untuk diverifikasi'
        ]);

        $this->notifikasiAntrean($targetStateName, $pengajuan->fresh());

        // R2 Sedang: kirim notifikasi & checklist otomatis ke Satgas PPKPT tanpa memblokir jalur reguler
        if ($assessment && $assessment->perlu_notifikasi_satgas) {
            \App\Services\NotifikasiService::kirimKeRole(
                'satgas_ppks',
                '[Notifikasi R2 Sedang] Kegiatan "' . $pengajuan->nama_kegiatan . '" oleh ' . $user->name . ' memiliki skor risiko ' . $assessment->skor_total . ' (R2 Sedang). Checklist mitigasi tersedia untuk pemantauan.'
            );
        }

        return redirect()->route('pengajuan.index')->with('success', $flashMessage);
    }

    /**
     * Hapus draft proposal beserta file fisiknya jika ada.
     */
    public function destroy(Pengajuan $pengajuan)
    {
        if ($pengajuan->user_id !== Auth::id()) {
            abort(403);
        }

        if ($pengajuan->state?->name !== WorkflowState::DRAFT) {
            return redirect()->route('pengajuan.index')->with('error', 'Hanya pengajuan berstatus draft yang dapat dihapus.');
        }

        if ($pengajuan->file_proposal && Storage::disk('local')->exists($pengajuan->file_proposal)) {
            Storage::disk('local')->delete($pengajuan->file_proposal);
        }
        if ($pengajuan->file_pakta_ppks && Storage::disk('local')->exists($pengajuan->file_pakta_ppks)) {
            Storage::disk('local')->delete($pengajuan->file_pakta_ppks);
        }

        $pengajuan->histori()->delete();
        $pengajuan->delete();

        return redirect()->route('pengajuan.index')->with('success', 'Draft proposal berhasil dihapus.');
    }

    /**
     * Batalkan pengajuan proposal yang sedang dalam proses verifikasi (sebelum pencairan dana).
     */
    public function batalkan(Request $request, Pengajuan $pengajuan)
    {
        if ($pengajuan->user_id !== Auth::id()) {
            abort(403);
        }

        $allowedCancelStates = [
            WorkflowState::PRODI_REVIEW,
            WorkflowState::DEKANAT_REVIEW,
            WorkflowState::SUBMITTED,
            WorkflowState::BEM_APPROVED,
            WorkflowState::PPKS_REVIEW,
            WorkflowState::BPM_APPROVED,
            WorkflowState::BKHM_APPROVED,
            WorkflowState::WR3_APPROVED,
            WorkflowState::TO_TREASURER,
        ];

        $currentStateName = $pengajuan->state?->name;

        if (!in_array($currentStateName, $allowedCancelStates)) {
            return redirect()->route('pengajuan.show', $pengajuan)
                ->with('error', 'Pengajuan tidak dapat dibatalkan pada status saat ini.');
        }

        $validated = $request->validate([
            'alasan' => 'required|string|min:5|max:500',
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 5 karakter.',
            'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        $cancelledState = WorkflowState::firstOrCreate(
            ['name' => WorkflowState::CANCELLED],
            [
                'label' => 'Dibatalkan Pengaju',
                'order_num' => 98,
                'pic_role' => 'Ormawa Pengaju',
                'pic_contact' => 'Dibatalkan oleh Pengaju',
            ]
        );

        $pengajuan->update([
            'workflow_state_id' => $cancelledState->id,
        ]);

        HistoriStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => Auth::id(),
            'workflow_state_id' => $cancelledState->id,
            'catatan' => 'Dibatalkan oleh pengaju (' . Auth::user()->name . '). Alasan: ' . $validated['alasan'],
        ]);

        // Kirim notifikasi ke role verifikator yang saat itu menangani antrean
        $currentVerifierRole = match ($currentStateName) {
            WorkflowState::PRODI_REVIEW => 'prodi',
            WorkflowState::DEKANAT_REVIEW => 'dekanat',
            WorkflowState::SUBMITTED => 'bem',
            WorkflowState::BEM_APPROVED => 'bpm',
            WorkflowState::PPKS_REVIEW => 'satgas_ppks',
            WorkflowState::BPM_APPROVED => 'bkhm',
            WorkflowState::BKHM_APPROVED => 'wr3',
            WorkflowState::WR3_APPROVED, WorkflowState::TO_TREASURER => 'bendahara',
            default => null,
        };

        if ($currentVerifierRole) {
            \App\Services\NotifikasiService::kirimKeVerifikatorPengajuan(
                $currentVerifierRole,
                $pengajuan,
                'Pengajuan "' . $pengajuan->nama_kegiatan . '" telah dibatalkan oleh pengaju (' . Auth::user()->name . '). Alasan: ' . $validated['alasan']
            );
        }

        return redirect()->route('pengajuan.index')->with('success', 'Pengajuan proposal berhasil dibatalkan.');
    }

    /**
     * FR-022 §22 no.2: beri tahu verifikator saat pengajuan masuk antrean mereka.
     */
    private function notifikasiAntrean(string $stateName, Pengajuan $pengajuan): void
    {
        $role = match ($stateName) {
            'prodi_review' => 'prodi',
            'dekanat_review' => 'dekanat',
            'submitted' => 'bem',
            'bem_approved' => 'bpm',
            'ppks_review' => 'satgas_ppks',
            'bpm_approved' => 'bkhm',
            'bkhm_approved' => 'wr3',
            'wr3_approved', 'to_treasurer' => 'bendahara',
            default => null,
        };

        if ($role) {
            \App\Services\NotifikasiService::kirimKeVerifikatorPengajuan(
                $role,
                $pengajuan,
                'Pengajuan "' . $pengajuan->nama_kegiatan . '" masuk antrean verifikasi Anda.'
            );
        }
    }

    /**
     * Simulasi live klasifikasi risiko Satgas PPKPT (AJAX endpoint untuk preview R1-R5).
     */
    public function simulasiRisiko(Request $request, SatgasRiskEngine $satgasEngine)
    {
        $payload = $request->input('satgas', []);
        $payload['waktu']['tanggal_mulai'] = $payload['waktu']['tanggal_mulai'] ?? $request->input('tanggal_mulai_kegiatan');
        $payload['waktu']['tanggal_selesai'] = $payload['waktu']['tanggal_selesai'] ?? $request->input('tanggal_selesai_kegiatan');

        $result = $satgasEngine->evaluate($payload, false);
        $meta = SatgasMatrixConfig::labelKategori($result['kategori_akhir']);

        return response()->json([
            'skor_kelompok' => $result['skor_kelompok'],
            'skor_total' => $result['skor_total'],
            'kategori_skor' => $result['kategori_skor'],
            'kategori_akhir' => $result['kategori_akhir'],
            'kategori_meta' => $meta,
            'status_kelayakan' => $result['status_kelayakan'],
            'pemicu_br' => $result['pemicu_br'],
            'alasan_tahan' => $result['alasan_tahan'],
            'larangan_alasan' => $result['larangan_alasan'],
            'butuh_izin_orang_tua' => $result['butuh_izin_orang_tua'],
            'kontrol_status' => $result['kontrol_status'],
        ]);
    }

    /**
     * Unduh PDF Surat Izin Kegiatan Standar (SOTK Dua Kamar & Pengesahan Terintegrasi).
     */
    public function suratIzinPdf(Pengajuan $pengajuan)
    {
        $user = Auth::user();
        if (! $pengajuan->canBeAccessedBy($user, ['admin', 'bkhm', 'wr3', 'bem', 'bpm', 'prodi', 'dekanat', 'satgas_ppks'])) {
            abort(403);
        }

        $pengajuan->load(['user', 'state', 'tandaTanganDigitals', 'satgasRiskAssessment.penelaah']);
        $konfig = Konfigurasi::pluck('nilai_konfigurasi', 'nama_konfigurasi');

        $pdf = Pdf::loadView('pengajuan.surat_izin_pdf', [
            'pengajuan' => $pengajuan,
            'konfig' => $konfig,
            'isPdf' => true,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('surat-izin-kegiatan-' . Str::slug($pengajuan->nama_kegiatan) . '.pdf');
    }

    /**
     * Unduh PDF Pakta Integritas PPKPT Digital Otomatis (DOC06).
     */
    public function paktaPpksPdf(Pengajuan $pengajuan)
    {
        $user = Auth::user();
        if (! $pengajuan->canBeAccessedBy($user, ['admin', 'bkhm', 'wr3', 'bem', 'bpm', 'prodi', 'dekanat', 'satgas_ppks'])) {
            abort(403);
        }

        $pengajuan->load(['user', 'state', 'satgasRiskAssessment']);
        $assessment = $pengajuan->satgasRiskAssessment;
        if (! $assessment) {
            abort(404, 'Data formulir risiko Satgas PPKPT belum tersedia.');
        }

        $konfig = Konfigurasi::pluck('nilai_konfigurasi', 'nama_konfigurasi');
        $qrCodeDataUri = \App\Services\DigitalSignatureService::generateQrCodeDataUri(
            route('pengajuan.show', $pengajuan) . '?doc=pakta-ppkpt&hash=' . substr((string) ($assessment->hash_substansi ?? $pengajuan->id), 0, 12),
            110
        );

        $pdf = Pdf::loadView('pengajuan.pakta_ppks_pdf', [
            'pengajuan' => $pengajuan,
            'assessment' => $assessment,
            'konfig' => $konfig,
            'qrCodeDataUri' => $qrCodeDataUri,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('pakta-integritas-ppkpt-' . Str::slug($pengajuan->nama_kegiatan) . '.pdf');
    }

    /**
     * Sajikan dokumen lampiran kondisional risiko Satgas secara privat (SEC-01).
     */
    public function dokumenRisiko(Pengajuan $pengajuan, string $jenis)
    {
        $user = Auth::user();
        if (! $pengajuan->canBeAccessedBy($user, ['admin', 'bkhm', 'wr3', 'bem', 'bpm', 'prodi', 'dekanat', 'satgas_ppks'])) {
            abort(403);
        }

        $allowedKeys = [
            'file_pakta_ppks',
            'file_izin_orang_tua',
            'file_sop_kegiatan',
            'file_tanggap_darurat',
            'file_kelayakan_fasilitas',
            'file_mitigasi',
            'file_surat_tugas_pendamping',
        ];
        abort_unless(in_array($jenis, $allowedKeys, true), 404);

        $files = $pengajuan->satgasRiskAssessment?->dokumen_files ?? [];
        $path = $files[$jenis] ?? ($jenis === 'file_pakta_ppks' ? $pengajuan->file_pakta_ppks : null);

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404, 'Berkas belum diunggah.');

        return Storage::disk('local')->response($path, $jenis . '-' . $pengajuan->id . '.pdf', [
            'Content-Type' => 'application/pdf',
        ], 'inline');
    }

    private function buildSatgasPayloadFromRequest(Request $request, Pengajuan $pengajuan, ?string $pathPakta): array
    {
        $s = $request->input('satgas', []);
        $user = Auth::user();

        $identitas = array_merge([
            'id_kegiatan' => $pengajuan->unique_code,
            'nama_kegiatan' => $pengajuan->nama_kegiatan,
            'jenis_penyelenggara' => $user->isHima() ? 'HIMA' : strtoupper($user->jenis_ormawa ?? ($user->roles->first()?->name ?? 'ORMAWA')),
            'nama_penyelenggara' => $user->name,
            'fakultas' => $user->fakultas,
            'program_studi' => $user->prodi,
            'penanggung_jawab' => $user->nama_ketua ?? $user->name,
            'nim_nip' => $user->nim_ketua ?? '-',
            'tanggal_pengajuan' => $pengajuan->tanggal_pengajuan,
        ], $s['identitas'] ?? []);

        $waktu = array_merge([
            'tanggal_mulai' => $pengajuan->tanggal_mulai_kegiatan?->format('Y-m-d') ?? $request->input('tanggal_mulai_kegiatan'),
            'tanggal_selesai' => $pengajuan->tanggal_selesai_kegiatan?->format('Y-m-d') ?? $request->input('tanggal_selesai_kegiatan'),
        ], $s['waktu'] ?? []);

        // Simpan file lampiran kondisional bila ada
        $dokumenFiles = [];
        if ($pathPakta) {
            $dokumenFiles['file_pakta_ppks'] = $pathPakta;
        }
        $fileKeys = [
            'file_izin_orang_tua',
            'file_sop_kegiatan',
            'file_tanggap_darurat',
            'file_kelayakan_fasilitas',
            'file_mitigasi',
            'file_surat_tugas_pendamping',
        ];
        foreach ($fileKeys as $fKey) {
            if ($request->hasFile($fKey)) {
                $uploaded = $request->file($fKey);
                $fname = time() . '_' . $fKey . '_' . Str::slug(pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME)) . '.pdf';
                $dokumenFiles[$fKey] = $uploaded->storeAs('satgas_dokumen', $fname, 'local');
            }
        }

        $existingDocs = $pengajuan->satgasRiskAssessment?->dokumen_files ?? [];
        $mergedDocs = array_merge($existingDocs, $dokumenFiles);

        $orgAgreed = ! empty($s['pernyataan_ketua_org_setuju']);
        $pelaksanaAgreed = ! empty($s['pernyataan_ketua_pelaksana_setuju']);
        $paktaDigitalOtomatis = ! empty($s['pakta_digital_otomatis']);
        $identitas['pakta_digital_otomatis'] = $paktaDigitalOtomatis;

        return [
            'identitas' => $identitas,
            'waktu' => $waktu,
            'lokasi' => $s['lokasi'] ?? [],
            'peserta' => $s['peserta'] ?? [],
            'pendamping' => $s['pendamping'] ?? [],
            'transportasi' => $s['transportasi'] ?? [],
            'mitra' => $s['mitra'] ?? [],
            'menginap' => $s['menginap'] ?? [],
            'kode_j' => $s['kode_j'] ?? [],
            'kode_t' => $s['kode_t'] ?? [],
            'kode_l' => $s['kode_l'] ?? [],
            'kode_f' => $s['kode_f'] ?? [],
            'kode_ps' => $s['kode_ps'] ?? [],
            'kode_rk' => $s['kode_rk'] ?? [],
            'kode_tr' => $s['kode_tr'] ?? [],
            'kode_in' => $s['kode_in'] ?? [],
            'kode_e' => $s['kode_e'] ?? [],
            'jawaban_b' => $s['jawaban_b'] ?? [],
            'uraian_j99' => $s['uraian_j99'] ?? null,
            'uraian_f99' => $s['uraian_f99'] ?? null,
            'rundown_belum_lengkap' => ! empty($s['rundown_belum_lengkap']),
            'riwayat_insiden' => ! empty($s['riwayat_insiden']),
            'dokumen_files' => $dokumenFiles,
            'has_file_pakta_ppks' => ! empty($mergedDocs['file_pakta_ppks']) || ! empty($pengajuan->file_pakta_ppks),
            'has_digital_pakta' => $paktaDigitalOtomatis && $orgAgreed && $pelaksanaAgreed,
            'pakta_digital_otomatis' => $paktaDigitalOtomatis,
            'has_file_izin_orang_tua' => ! empty($mergedDocs['file_izin_orang_tua']),
            'pernyataan_ketua_org' => [
                'disetujui' => $orgAgreed,
                'nama' => $user->nama_ketua ?? $user->name,
                'nim' => $user->nim_ketua ?? '-',
                'user_id' => $user->id,
                'waktu' => $orgAgreed ? now()->toIso8601String() : null,
                'versi_pernyataan' => SatgasMatrixConfig::VERSI_PERNYATAAN,
            ],
            'pernyataan_ketua_pelaksana' => [
                'disetujui' => $pelaksanaAgreed,
                'nama' => $identitas['ketua_pelaksana'] ?? ($user->nama_ketua ?? $user->name),
                'nim' => $identitas['nim_ketua_pelaksana'] ?? ($user->nim_ketua ?? '-'),
                'waktu' => $pelaksanaAgreed ? now()->toIso8601String() : null,
                'versi_pernyataan' => SatgasMatrixConfig::VERSI_PERNYATAAN,
            ],
        ];
    }

    private function deriveLegacyKategori(array $payload): string
    {
        if (($payload['waktu']['menginap'] ?? 'tidak') === 'ya') {
            return 'menginap';
        }
        if (($payload['lokasi']['dalam_area_kampus'] ?? 'ya') === 'tidak') {
            return 'luar_kampus';
        }
        foreach ($payload['kode_l'] ?? [] as $code) {
            if (! empty(SatgasMatrixConfig::lokasi()[$code]['luar_kampus'])) {
                return 'luar_kampus';
            }
        }
        return 'dalam_kampus';
    }

    private function getSatgasFormConfig(): array
    {
        return [
            'jenisKegiatan' => SatgasMatrixConfig::jenisKegiatan(),
            'waktu' => SatgasMatrixConfig::waktu(),
            'lokasi' => SatgasMatrixConfig::lokasi(),
            'aktivitasFisik' => SatgasMatrixConfig::aktivitasFisik(),
            'peserta' => SatgasMatrixConfig::peserta(),
            'relasiKuasa' => SatgasMatrixConfig::relasiKuasa(),
            'transportasi' => SatgasMatrixConfig::transportasi(),
            'menginap' => SatgasMatrixConfig::menginap(),
            'mitra' => SatgasMatrixConfig::mitra(),
            'unsurTerlarang' => SatgasMatrixConfig::unsurTerlarang(),
        ];
    }

    /**
     * BR-04: batas nominal pengajuan terhadap sisa saldo pengaju.
     * Mengembalikan pesan error bila melebihi, atau null bila valid.
     */
    private function validasiBatasSaldo(float $nominal): ?string
    {
        $saldo = (float) Auth::user()->saldo;

        if ($nominal > $saldo) {
            return 'Dana yang diajukan (Rp ' . number_format($nominal, 0, ',', '.')
                . ') melebihi sisa saldo Anda (Rp ' . number_format($saldo, 0, ',', '.') . ').';
        }

        return null;
    }
}
