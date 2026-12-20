<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use App\Models\HistoriStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerifikasiController extends Controller
{
    public function index(Request $request)
    {
        $userRole = Auth::user()->roles->first()->name;

        if ($userRole === 'admin') {
            $pengajuans = Pengajuan::with(['user', 'state', 'programKerja'])->latest()->paginate(10);
            return view('verifikasi.index', compact('pengajuans'));
        }

        // Find all transitions allowed for this user's role
        $allowedTransitions = WorkflowTransition::where('required_role', $userRole)->get();
        $allowedStateIds = $allowedTransitions->pluck('from_state_id')->unique();

        // KRITIS-1 Opsi C: antrean verifikator TIDAK BOLEH menampilkan pengajuan berstate
        // `draft`. Draft adalah milik pengaju (disubmit via `PengajuanController::ajukan`),
        // bukan domain verifikator. Membiarkannya tampil membocorkan daftar draft pengaju
        // lain dan, sebelum patch A, memungkinkan transisi `draft -> ...` diterapkan dari
        // antrean verifikator — melompati tahap BR-03/BR-14.
        $draftStateId = WorkflowState::where('name', 'draft')->value('id');
        if ($draftStateId) {
            $allowedStateIds = $allowedStateIds->reject($draftStateId);
        }

        // Get all pengajuan that are currently in a state that this user can action
        $query = Pengajuan::whereIn('workflow_state_id', $allowedStateIds)
            ->with(['user', 'state', 'programKerja', 'satgasRiskAssessment']);

        // Scoping SOTK Dua Kamar untuk Prodi (berdasarkan Prodi/Kode Prodi) & Dekanat (berdasarkan 2 Fakultas ITG)
        $currentUser = Auth::user();
        if ($userRole === 'prodi') {
            $query->forProdiUser($currentUser);
        } elseif ($userRole === 'dekanat') {
            $query->forDekanatUser($currentUser);
        } elseif ($userRole === 'bkhm') {
            // HIMA cukup sampai Dekanat (dan Satgas bila R3/R4) lalu langsung ke Bendahara / selesai izin;
            // BKHM tidak perlu antrean verifikasi/ajukan pencairan untuk HIMA di wr3_approved.
            $wr3StateId = WorkflowState::where('name', WorkflowState::WR3_APPROVED)->value('id');
            if ($wr3StateId) {
                $query->where(function ($q) use ($wr3StateId) {
                    $q->where('workflow_state_id', '!=', $wr3StateId)
                        ->orWhere(function ($nonHimaQ) {
                            $nonHimaQ->where('dana_diajukan', '>', 0)
                                ->whereHas('user', function ($uq) {
                                    $uq->where(function ($x) {
                                        $x->whereNull('jenis_ormawa')->orWhere('jenis_ormawa', '!=', 'hima');
                                    })->whereNull('kode_prodi')->whereNull('prodi')->where('name', 'not like', '%HIMA%');
                                });
                        });
                });
            }
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'siap_bendahara') {
                $query->whereHas('state', fn($q) => $q->where('name', WorkflowState::WR3_APPROVED));
            } elseif ($status === 'proposal') {
                $query->whereHas('state', fn($q) => $q->whereIn('name', [WorkflowState::SUBMITTED, WorkflowState::BEM_APPROVED, WorkflowState::BPM_APPROVED]));
            } elseif ($status === 'lpj') {
                $query->whereHas('state', fn($q) => $q->whereIn('name', [
                    WorkflowState::LPJ_PRODI_REVIEW,
                    WorkflowState::LPJ_DEKANAT_REVIEW,
                    WorkflowState::LPJ_SUBMITTED,
                    WorkflowState::LPJ_WR3_REVIEW,
                ]));
            } else {
                $query->whereHas('state', fn($q) => $q->where('name', $status));
            }
        }

        $pengajuans = $query->latest()
            ->paginate(10)
            ->withQueryString();
            
        return view('verifikasi.index', compact('pengajuans'));
    }

    public function show(Pengajuan $pengajuan)
    {
        $currentUser = Auth::user();
        $userRole = $currentUser->roles->first()->name;

        if ($userRole === 'satgas_ppks' && $pengajuan->isBypassPpks()) {
            abort(403, 'Pengajuan ini tidak memerlukan telaah Satgas PPKPT.');
        }

        if ($userRole === 'bkhm' && $pengajuan->isHima() && $pengajuan->state?->name === WorkflowState::WR3_APPROVED) {
            abort(403, 'Pengajuan HIMA ini telah selesai disahkan di tingkat Dekanat (tanpa verifikasi BKHM).');
        }

        if ($userRole === 'prodi' && ! $this->prodiMatchesPengajuan($currentUser, $pengajuan)) {
            abort(403, 'Pengajuan ini bukan berasal dari HIMA Program Studi Anda.');
        }
        if ($userRole === 'dekanat' && ! $this->dekanatMatchesPengajuan($currentUser, $pengajuan)) {
            abort(403, 'Pengajuan ini bukan berasal dari Fakultas Anda.');
        }

        $pengajuan->load(['user', 'state', 'histori.user', 'histori.state', 'programKerja', 'komunikasi.user', 'tandaTanganDigitals', 'satgasRiskAssessment.penelaah']);

        if ($userRole === 'admin') {
            $availableTransitions = collect();
            return view('verifikasi.show', compact('pengajuan', 'availableTransitions'));
        }
        
        // Get transitions available for this specific state AND this user's role
        $availableTransitions = WorkflowTransition::where('from_state_id', $pengajuan->workflow_state_id)
            ->where('required_role', $userRole)
            ->with(['fromState', 'toState'])
            ->get();

        // KRITIS-1 Opsi C: transisi yang berangkat dari state `draft` (submit/ajukan)
        // adalah milik pengaju, BUKAN verifikator. Jangan ekspos tombolnya kepada
        // verifikator yang bukan pemilik pengajuan — meskipun secara teknis role-nya
        // punya transisi tersebut (bem/bpm juga bisa menjadi pengaju).
        $availableTransitions = $availableTransitions->reject(
            fn ($t) => $t->fromState->name === 'draft' && $pengajuan->user_id !== Auth::id()
        );

        // Filter alur Satgas PPKPT vs Bypass untuk BPM, Dekanat, & Satgas (HIMA langsung ke Bendahara / Selesai)
        if ($userRole === 'bpm') {
            if ($pengajuan->isBypassPpks()) {
                $availableTransitions = $availableTransitions->reject(
                    fn ($t) => $t->toState->name === 'ppks_review'
                );
            } else {
                $availableTransitions = $availableTransitions->reject(
                    fn ($t) => $t->fromState->name === 'bem_approved' && $t->toState->name === 'bpm_approved'
                );
            }
        } elseif ($userRole === 'dekanat') {
            // HIMA cukup sampai Dekanat -> langsung ke Bendahara (dana > 0) / Sahkan Izin (dana = 0) dengan informasi ke BKHM & WR3
            $needsDana = (float) $pengajuan->dana_diajukan > 0;
            $availableTransitions = $availableTransitions->reject(function ($t) use ($pengajuan, $needsDana) {
                $to = $t->toState->name;
                if ($to === 'bpm_approved') {
                    return true;
                }
                if (! $pengajuan->isBypassPpks()) {
                    return in_array($to, ['to_treasurer', 'wr3_approved'], true);
                }
                if ($to === 'ppks_review') {
                    return true;
                }
                return $needsDana ? $to === 'wr3_approved' : $to === 'to_treasurer';
            });
        } elseif ($userRole === 'satgas_ppks') {
            $needsDana = (float) $pengajuan->dana_diajukan > 0;
            $availableTransitions = $availableTransitions->reject(function ($t) use ($pengajuan, $needsDana) {
                $to = $t->toState->name;
                if ($pengajuan->isHima()) {
                    if ($to === 'bpm_approved') {
                        return true;
                    }
                    return $needsDana ? $to === 'wr3_approved' : $to === 'to_treasurer';
                }
                return in_array($to, ['to_treasurer', 'wr3_approved'], true);
            });
        }

        return view('verifikasi.show', compact('pengajuan', 'availableTransitions'));
    }

    public function process(Request $request, Pengajuan $pengajuan)
    {
        $request->validate([
            'transition_id' => 'required|exists:workflow_transitions,id',
            'catatan' => 'nullable|string',
            'nomor_surat' => 'nullable|string|max:255',
            'satgas_hasil' => 'nullable|in:direkomendasikan,direkomendasikan_dengan_syarat,tidak_direkomendasikan',
            'satgas_catatan_syarat' => 'nullable|string',
            'satgas_berita_acara' => 'nullable|string',
            'satgas_nomor_rekomendasi' => 'nullable|string|max:100',
            'satgas_masa_berlaku' => 'nullable|string|max:100',
        ]);

        $transition = WorkflowTransition::with(['fromState', 'toState'])->findOrFail($request->transition_id);
        $currentUser = Auth::user();
        $userRole = $currentUser->roles->first()->name;

        if ($userRole === 'satgas_ppks' && $pengajuan->isBypassPpks()) {
            abort(403, 'Pengajuan ini adalah permohonan non-risiko yang tidak melalui Satgas PPKPT.');
        }
        if ($userRole === 'prodi' && ! $this->prodiMatchesPengajuan($currentUser, $pengajuan)) {
            abort(403, 'Pengajuan ini bukan berasal dari HIMA Program Studi Anda.');
        }
        if ($userRole === 'dekanat' && ! $this->dekanatMatchesPengajuan($currentUser, $pengajuan)) {
            abort(403, 'Pengajuan ini bukan berasal dari Fakultas Anda.');
        }

        // Guard alur Satgas PPKPT vs Bypass untuk BPM, Dekanat, & Satgas
        if ($userRole === 'bpm') {
            if ($pengajuan->isBypassPpks() && $transition->toState->name === 'ppks_review') {
                abort(403, 'Pengajuan ini tidak memerlukan telaah Satgas PPKPT.');
            }
            if (! $pengajuan->isBypassPpks() && $transition->fromState->name === 'bem_approved' && $transition->toState->name === 'bpm_approved') {
                abort(403, 'Proposal kegiatan ini berisiko R3/R4 dan wajib ditelaah oleh Satgas PPKPT terlebih dahulu.');
            }
        } elseif ($userRole === 'dekanat' && $transition->fromState->name === 'dekanat_review') {
            if ($transition->toState->name === 'bpm_approved') {
                abort(403, 'Pengajuan HIMA langsung diteruskan ke Bendahara / disahkan Dekanat dengan notifikasi informasi ke BKHM & WR3.');
            }
            if ($pengajuan->isBypassPpks() && $transition->toState->name === 'ppks_review') {
                abort(403, 'Pengajuan ini tidak memerlukan telaah Satgas PPKPT.');
            }
            if (! $pengajuan->isBypassPpks() && in_array($transition->toState->name, ['to_treasurer', 'wr3_approved'], true)) {
                abort(403, 'Proposal kegiatan HIMA ini berisiko R3/R4 dan wajib ditelaah oleh Satgas PPKPT terlebih dahulu.');
            }
        } elseif ($userRole === 'satgas_ppks' && $transition->fromState->name === 'ppks_review') {
            if ($pengajuan->isHima() && $transition->toState->name === 'bpm_approved') {
                abort(403, 'Pengajuan HIMA langsung diteruskan ke Bendahara / disahkan pelaksanaannya tanpa antrean verifikasi BKHM & WR3.');
            }
            if (! $pengajuan->isHima() && in_array($transition->toState->name, ['to_treasurer', 'wr3_approved'], true)) {
                abort(403, 'Pengajuan Non-HIMA/UKM wajib diteruskan ke BKHM terlebih dahulu.');
            }
        }

        // Verify the transition is valid for the current state and user's role
        if ($transition->from_state_id !== $pengajuan->workflow_state_id || $transition->required_role !== $userRole) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        // KRITIS-1 Opsi A: transisi yang berangkat dari state `draft` (submit/ajukan)
        // hanya boleh dipakai oleh PEMILIK pengajuan. Role bem/bpm secara teknis punya
        // transisi `draft -> ...` karena mereka juga bisa menjadi pengaju; guard ini
        // mencegah mereka memakai transisi itu terhadap draft milik pengaju lain, yang
        // akan melompati tahap verifikasi berjenjang (BR-03 / BR-14).
        if ($transition->fromState->name === 'draft' && $pengajuan->user_id !== Auth::id()) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        // Jika menolak atau revisi (termasuk revisi proposal ke draft atau revisi LPJ ke funds_disbursed), catatan wajib diisi
        $isRejecting = in_array($transition->toState->name, ['rejected', 'draft']) 
            || ($transition->toState->name === 'funds_disbursed' && str_contains(strtolower($transition->action_label), 'revisi'));
        if ($isRejecting && empty($request->catatan)) {
            return back()->withInput()->with('error', 'Catatan wajib diisi jika menolak atau merevisi pengajuan.');
        }

        // BKHM Tahap 1 (bpm_approved → bkhm_approved): nomor surat wajib diisi
        // sebelum meneruskan ke WR3. Target mengikuti nama state pada WorkflowSeeder.
        if ($userRole === 'bkhm'
            && $transition->toState->name === 'bkhm_approved'
            && ! $pengajuan->nomor_surat
            && ! $request->nomor_surat) {
            return back()->with('error', 'Nomor surat wajib diisi sebelum meneruskan ke WR3.');
        }

        // Apply transition
        $dataToUpdate = [
            'workflow_state_id' => $transition->to_state_id
        ];

        // FR-009: revisi/tolak dikembalikan ke pengusul; simpan titik penolakan
        // agar pengajuan ulang kembali ke tahap yang menolak.
        if ($isRejecting) {
            $dataToUpdate['rejected_from_state_id'] = $pengajuan->workflow_state_id;
        } else {
            $dataToUpdate['rejected_from_state_id'] = null;
        }

        // BR-11: pengesahan akhir LPJ oleh BKHM (Non-HIMA: BEM/BPM/UKM) atau Dekanat (HIMA) sekaligus menandai evaluasi termin selesai
        if (in_array($userRole, ['bkhm', 'wr3', 'dekanat'], true) && $transition->toState->name === 'completed') {
            $dataToUpdate['evaluasi_termin_ok'] = true;
        }

        // Catat pengesahan spesifik Prodi & Dekanat (SOTK Dua Kamar) — hanya untuk tahap proposal
        if ($userRole === 'prodi' && $transition->fromState?->name === 'prodi_review' && ! $isRejecting) {
            $dataToUpdate['verified_prodi_at'] = now();
            if ($request->filled('catatan')) {
                $dataToUpdate['catatan_prodi'] = $request->catatan;
            }
        }
        if ($userRole === 'dekanat' && $transition->fromState?->name === 'dekanat_review' && ! $isRejecting) {
            $dataToUpdate['verified_dekanat_at'] = now();
            if ($request->filled('catatan')) {
                $dataToUpdate['catatan_dekanat'] = $request->catatan;
            }
        }

        // Catat pengesahan & hasil telaah spesifik Satgas PPKPT (I3)
        $assessment = $pengajuan->satgasRiskAssessment;
        if ($userRole === 'satgas_ppks') {
            if (! $isRejecting) {
                if ($assessment) {
                    $hasilSatgas = $request->input('satgas_hasil') ?: 'direkomendasikan';
                    if ($hasilSatgas === 'tidak_direkomendasikan') {
                        return back()->withInput()->with('error', 'Hasil telaah "Tidak Direkomendasikan" tidak dapat disetujui lanjut. Gunakan tombol Tolak atau Revisi.');
                    }
                    if ($assessment->kategori_akhir === 'R4' && empty($request->input('satgas_berita_acara'))) {
                        return back()->withInput()->with('error', 'Berita acara telaah mendalam wajib diisi untuk kegiatan kategori R4 Sangat Tinggi.');
                    }
                    $assessment->update([
                        'satgas_hasil' => $hasilSatgas,
                        'satgas_catatan_syarat' => $request->input('satgas_catatan_syarat') ?: $request->input('catatan'),
                        'satgas_berita_acara' => $request->input('satgas_berita_acara'),
                        'satgas_nomor_rekomendasi' => $request->input('satgas_nomor_rekomendasi') ?: ('REK-PPKPT/' . date('Y') . '/' . str_pad((string) $pengajuan->id, 4, '0', STR_PAD_LEFT)),
                        'satgas_masa_berlaku' => $request->input('satgas_masa_berlaku'),
                        'satgas_penelaah_id' => Auth::id(),
                        'satgas_ditelaah_at' => now(),
                    ]);
                }

                $dataToUpdate['verified_ppks_at'] = now();
                if ($request->filled('catatan') || $request->filled('satgas_catatan_syarat')) {
                    $dataToUpdate['catatan_ppks'] = $request->input('satgas_catatan_syarat') ?: $request->input('catatan');
                }
            } elseif ($assessment) {
                $assessment->update([
                    'satgas_hasil' => 'tidak_direkomendasikan',
                    'satgas_catatan_syarat' => $request->input('catatan'),
                    'satgas_penelaah_id' => Auth::id(),
                    'satgas_ditelaah_at' => now(),
                ]);
            }
        }

        // Save nomor_surat if provided (BKHM / Dekanat / Satgas untuk HIMA langsung)
        if ($request->filled('nomor_surat')) {
            $dataToUpdate['nomor_surat'] = $request->nomor_surat;
        } elseif (
            ! $isRejecting
            && $pengajuan->isHima()
            && ! $pengajuan->nomor_surat
            && in_array($transition->toState->name, ['to_treasurer', 'wr3_approved'], true)
        ) {
            $dataToUpdate['nomor_surat'] = 'IZIN/' . $pengajuan->unique_code . '/' . date('Y');
        }

        $pengajuan->update($dataToUpdate);

        HistoriStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => Auth::id(),
            'workflow_state_id' => $transition->to_state_id,
            'catatan' => $request->catatan ?? 'Status diubah: ' . $transition->action_label,
            'catatan_kendala' => $isRejecting ? ($request->catatan ?? 'Pengajuan dikembalikan/ditolak pada tahap ' . $transition->toState->label) : null
        ]);

        // FR-025: notifikasi ke pengaju atas perubahan status.
        \App\Services\NotifikasiService::kirim(
            $pengajuan->user_id,
            'Pengajuan "' . $pengajuan->nama_kegiatan . '" kini berstatus: ' . $transition->toState->label . '.'
        );

        // FR-022: beri tahu verifikator tahap berikutnya bahwa pengajuan masuk ke antrean mereka
        if (! $isRejecting) {
            // Tentukan role tanda tangan digital: jika LPJ, bedakan agar tanda tangan proposal tidak tertimpa
            $sigRole = match (true) {
                $transition->fromState?->name === 'lpj_prodi_review' && $userRole === 'prodi' => 'prodi_lpj',
                $transition->fromState?->name === 'lpj_dekanat_review' && $userRole === 'dekanat' => 'dekanat_lpj',
                $transition->fromState?->name === 'lpj_submitted' && $userRole === 'bkhm' => 'bkhm_lpj',
                $transition->fromState?->name === 'lpj_wr3_review' && $userRole === 'wr3' => 'wr3_lpj',
                default => $userRole,
            };

            // Bubuhkan tanda tangan digital otentik pejabat verifikator
            \App\Services\DigitalSignatureService::sign($pengajuan->fresh(), Auth::user(), $sigRole);

            // Bersihkan cache dokumen gabungan agar Lembar Pengesahan langsung memuat TTD terbaru
            \App\Services\LpjDocumentService::clearCache($pengajuan);

            $nextRole = match ($transition->toState->name) {
                'prodi_review' => 'prodi',
                'dekanat_review' => 'dekanat',
                'submitted' => 'bem',
                'bem_approved' => 'bpm',
                'ppks_review' => 'satgas_ppks',
                'bpm_approved' => 'bkhm',
                'bkhm_approved' => 'wr3',
                'wr3_approved' => (! $pengajuan->isHima() && (float) $pengajuan->dana_diajukan > 0) ? 'bkhm' : null,
                'to_treasurer' => 'bendahara',
                'lpj_prodi_review' => 'prodi',
                'lpj_dekanat_review' => 'dekanat',
                'lpj_wr3_review' => 'wr3',
                'completed' => $pengajuan->isHima() ? 'prodi' : null,
                default => null,
            };

            // LPJ Non-HIMA (BEM, BPM, UKM) selesai disahkan oleh BKHM -> kirim pemberitahuan otomatis ke WR3 (tanpa verifikasi)
            if ($transition->fromState?->name === 'lpj_submitted'
                && $userRole === 'bkhm'
                && $transition->toState->name === 'completed') {
                \App\Services\NotifikasiService::kirimKeRole(
                    'wr3',
                    '[Informasi LPJ — Tanpa Verifikasi] LPJ kegiatan "' . $pengajuan->nama_kegiatan . '" dari '
                    . ($pengajuan->user->name ?? 'Ormawa')
                    . ' telah diverifikasi & disahkan oleh BKHM (Selesai).'
                );
            }

            // HIMA langsung dari Dekanat / Satgas ke Bendahara / Selesai Izin: kirim informasi saja ke BKHM & WR3 (tanpa verifikasi)
            if ($pengajuan->isHima()
                && in_array($userRole, ['dekanat', 'satgas_ppks'], true)
                && in_array($transition->toState->name, ['to_treasurer', 'wr3_approved'], true)) {
                $infoMsg = '[Informasi HIMA — Tanpa Verifikasi] Pengajuan "' . $pengajuan->nama_kegiatan . '" dari '
                    . ($pengajuan->user->name ?? 'HIMA') . ' telah disetujui hingga Dekanat'
                    . ($userRole === 'satgas_ppks' ? ' dan ditelaah Satgas PPKPT' : '')
                    . ($transition->toState->name === 'to_treasurer'
                        ? ' serta langsung diteruskan ke Bendahara untuk pencairan.'
                        : ' (tanpa pencairan dana, siap dilaksanakan).');

                \App\Services\NotifikasiService::kirimKeRole('bkhm', $infoMsg);
                \App\Services\NotifikasiService::kirimKeRole('wr3', $infoMsg);
            }

            if ($nextRole) {
                $nextRoleLabel = match ($nextRole) {
                    'prodi' => 'Kaprodi',
                    'dekanat' => 'Dekanat Fakultas',
                    'satgas_ppks' => 'Satgas PPKPT',
                    'bem' => 'BEM',
                    'bpm' => 'BPM',
                    'bkhm' => 'BKHM',
                    'wr3' => 'Wakil Rektor III',
                    'bendahara' => 'Bendahara',
                    default => strtoupper($nextRole),
                };

                $pesanNotifikasi = match ($transition->toState->name) {
                    'lpj_dekanat_review' => 'Laporan Pertanggungjawaban (LPJ) HIMA untuk kegiatan "' . $pengajuan->nama_kegiatan . '" telah disetujui oleh Kaprodi dan kini menunggu pengesahan akhir dari Dekanat Fakultas.',
                    'lpj_wr3_review' => 'Laporan Pertanggungjawaban (LPJ) untuk kegiatan "' . $pengajuan->nama_kegiatan . '" telah disetujui & dilegalisir oleh BKHM dan kini menunggu verifikasi akhir dari Wakil Rektor III.',
                    'completed' => $pengajuan->isHima()
                        ? 'Laporan Pertanggungjawaban (LPJ) HIMA untuk kegiatan "' . $pengajuan->nama_kegiatan . '" telah disahkan lengkap oleh Dekanat Fakultas.'
                        : 'Laporan Pertanggungjawaban (LPJ) untuk kegiatan "' . $pengajuan->nama_kegiatan . '" telah diverifikasi & dilegalisir lengkap oleh Wakil Rektor III. Seluruh rangkaian kegiatan telah resmi selesai.',
                    default => 'Pengajuan "' . $pengajuan->nama_kegiatan . '" telah diproses oleh ' . strtoupper($userRole) . ' dan kini masuk ke antrean ' . $nextRoleLabel . '.',
                };

                \App\Services\NotifikasiService::kirimKeVerifikatorPengajuan(
                    $nextRole,
                    $pengajuan,
                    $pesanNotifikasi
                );
            }
        }

        // FR-022 §22 no.9: penolakan oleh lembaga Non-HIMA juga diberitahukan ke akun BEM.
        if ($isRejecting && $pengajuan->user && $pengajuan->user->hasRole('ormawa') && ! $pengajuan->isHima()) {
            \App\Services\NotifikasiService::kirimKeRole(
                'bem',
                'Proposal "' . $pengajuan->nama_kegiatan . '" ditolak/dikembalikan pada tahap '
                    . ($transition->fromState->label ?? 'verifikasi') . '.'
            );
        }

        return redirect()->route('verifikasi.index')->with('success', 'Pengajuan berhasil diproses.');
    }

    /**
     * BR-11: tandai evaluasi termin selesai agar pencairan termin berikutnya memungkinkan.
     */
    public function evaluasiTermin(Pengajuan $pengajuan)
    {
        $role = Auth::user()->roles->first()->name;

        if (! in_array($role, ['wr3', 'bkhm', 'admin'], true)) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        if ($pengajuan->state->name !== 'funds_disbursed') {
            return back()->with('error', 'Evaluasi termin hanya dapat ditandai setelah dana termin sebelumnya dicairkan.');
        }

        $pengajuan->update(['evaluasi_termin_ok' => true]);

        HistoriStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => Auth::id(),
            'workflow_state_id' => $pengajuan->workflow_state_id,
            'catatan' => 'Evaluasi termin ditandai selesai (BR-11).',
        ]);

        return back()->with('success', 'Evaluasi termin ditandai selesai.');
    }

    private function prodiMatchesPengajuan(\App\Models\User $prodiUser, Pengajuan $pengajuan): bool
    {
        return $prodiUser->matchesProdiUser($pengajuan->user);
    }

    private function dekanatMatchesPengajuan(\App\Models\User $dekanatUser, Pengajuan $pengajuan): bool
    {
        return $dekanatUser->matchesDekanatUser($pengajuan->user);
    }
}
