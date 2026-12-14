<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\MasterBarang;
use App\Models\MasterRuangan;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanTempat;
use App\Services\DigitalSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PeminjamanController extends Controller
{
    protected function checkHimaAccess()
    {
        if (Auth::user() && Auth::user()->isHima() && !\App\Models\HimaFiturSetting::isAktif('sarpras')) {
            return redirect()->route('dashboard')
                ->with('error', 'Fitur peminjaman fasilitas (sarpras) saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.')
                ->with('warning', 'Fitur peminjaman fasilitas (sarpras) saat ini dinonaktifkan oleh BKHM untuk Himpunan Mahasiswa.');
        }
        return null;
    }

    // Opsi A: Riwayat terpisah - Tempat (hanya milik sendiri)
    public function historyTempat()
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $peminjaman_tempat = (Auth::user()->hasRole('admin') ? PeminjamanTempat::query() : PeminjamanTempat::where('user_id', Auth::id()))
            ->with(['ruangan', 'suratPermohonan'])
            ->latest()
            ->get();
        return view('peminjaman.tempat_history', compact('peminjaman_tempat'));
    }

    // Opsi A: Riwayat terpisah - Barang (hanya milik sendiri)
    public function historyBarang()
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $peminjaman_barang = (Auth::user()->hasRole('admin') ? PeminjamanBarang::query() : PeminjamanBarang::where('user_id', Auth::id()))
            ->with('suratPermohonan')
            ->latest()
            ->get();
        return view('peminjaman.barang_history', compact('peminjaman_barang'));
    }

    // Menampilkan daftar peminjaman untuk Ormawa (gabungan - legacy, redirect ke tempat)
    public function index()
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $peminjaman_tempat = (Auth::user()->hasRole('admin') ? PeminjamanTempat::query() : PeminjamanTempat::where('user_id', Auth::id()))
            ->with('ruangan')
            ->latest()
            ->get();
            
        $peminjaman_barang = (Auth::user()->hasRole('admin') ? PeminjamanBarang::query() : PeminjamanBarang::where('user_id', Auth::id()))
            ->latest()
            ->get();
            
        return view('peminjaman.index', compact('peminjaman_tempat', 'peminjaman_barang'));
    }

    // Form pinjam ruangan
    public function createTempat()
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $ruangans = MasterRuangan::where('status_aktif', true)->get();

        // FR-018 / UI-013: kalender ketersediaan ruangan (gabungan peminjaman aktif + jadwal perkuliahan)
        $peminjamanTempat = PeminjamanTempat::with('ruangan')
            ->whereIn('status_akhir', ['Selesai / Disetujui', 'Proses Sarpras'])
            ->where('tgl_selesai', '>=', now()->toDateString())
            ->get();

        // Generate visual events 30 hari ke depan untuk jadwal perkuliahan rutin
        $jadwalKuliahAktif = \App\Models\JadwalKuliah::with('ruangan')
            ->where('aktif', true)
            ->get();

        $kuliahEvents = [];
        $startDate = now()->startOfWeek();
        $endDate = now()->addDays(30);

        for ($curr = $startDate->copy(); $curr->lte($endDate); $curr->addDay()) {
            $isoDay = $curr->isoWeekday();
            $dateStr = $curr->toDateString();

            foreach ($jadwalKuliahAktif->where('hari', $isoDay) as $jk) {
                $kuliahEvents[] = [
                    'title' => '[Kuliah] ' . $jk->mata_kuliah . ' (' . ($jk->ruangan->nama_ruangan ?? '-') . ')',
                    'start' => $dateStr . 'T' . substr($jk->jam_mulai, 0, 5),
                    'end' => $dateStr . 'T' . substr($jk->jam_selesai, 0, 5),
                    'color' => '#2563eb', // Biru
                    'ruangan_id' => $jk->ruangan_id,
                ];
            }
        }

        return view('peminjaman.create_tempat', compact('ruangans', 'peminjamanTempat', 'kuliahEvents'));
    }

    /**
     * Endpoint ketersediaan jadwal ruangan untuk tanggal tertentu (AJAX Slot Checker)
     */
    public function jadwalRuangan(Request $request)
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $ruanganId = $request->query('ruangan_id');
        $tanggal = $request->query('tanggal', now()->toDateString());

        if (! $ruanganId) {
            return response()->json(['kuliah' => [], 'peminjaman' => []]);
        }

        $date = \Carbon\Carbon::parse($tanggal);
        $dayOfWeek = $date->isoWeekday();

        $kuliah = \App\Models\JadwalKuliah::where('ruangan_id', $ruanganId)
            ->where('hari', $dayOfWeek)
            ->where('aktif', true)
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn($k) => [
                'tipe' => 'kuliah',
                'judul' => $k->mata_kuliah . ($k->semester ? ' (Sem ' . $k->semester . ')' : ''),
                'jam_mulai' => substr($k->jam_mulai, 0, 5),
                'jam_selesai' => substr($k->jam_selesai, 0, 5),
            ]);

        $peminjaman = PeminjamanTempat::where('ruangan_id', $ruanganId)
            ->whereNotIn('status_akhir', ['Ditolak Sarpras', 'Ditolak BKHM'])
            ->where('tgl_mulai', '<=', $tanggal)
            ->where('tgl_selesai', '>=', $tanggal)
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn($p) => [
                'tipe' => 'peminjaman',
                'judul' => $p->nama_kegiatan . ' (' . $p->status_akhir . ')',
                'jam_mulai' => substr($p->jam_mulai, 0, 5),
                'jam_selesai' => substr($p->jam_selesai, 0, 5),
            ]);

        return response()->json([
            'ruangan_id' => $ruanganId,
            'tanggal' => $tanggal,
            'hari_nama' => \App\Models\JadwalKuliah::HARI[$dayOfWeek] ?? '',
            'kuliah' => $kuliah,
            'peminjaman' => $peminjaman,
        ]);
    }

    // Store pinjam ruangan
    public function storeTempat(Request $request)
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $rules = [
            'ruangan_id' => 'required|exists:master_ruangan,id',
            'nama_kegiatan' => 'required|string|max:255',
            'tgl_mulai' => 'required|date|after_or_equal:today',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'deskripsi_kegiatan' => 'nullable|string',
        ];

        $request->validate($rules);

        // Cek konflik jadwal ruangan (overlap tanggal + jam secara presisi)
        $newStart = \Carbon\Carbon::parse($request->tgl_mulai.' '.$request->jam_mulai);
        $newEnd = \Carbon\Carbon::parse($request->tgl_selesai.' '.$request->jam_selesai);

        $konflik = PeminjamanTempat::where('ruangan_id', $request->ruangan_id)
            ->whereNotIn('status_akhir', ['Ditolak Sarpras', 'Ditolak BKHM'])
            // Kandidat: rentang tanggal beririsan (filter kasar di DB)
            ->where('tgl_mulai', '<=', $request->tgl_selesai)
            ->where('tgl_selesai', '>=', $request->tgl_mulai)
            ->get()
            // Presisi: existing.start < new.end AND existing.end > new.start
            ->contains(function ($existing) use ($newStart, $newEnd) {
                $existingStart = \Carbon\Carbon::parse($existing->tgl_mulai.' '.$existing->jam_mulai);
                $existingEnd = \Carbon\Carbon::parse($existing->tgl_selesai.' '.$existing->jam_selesai);

                return $existingStart->lt($newEnd) && $existingEnd->gt($newStart);
            });

        if ($konflik) {
            return back()->withInput()->with('error', 'Ruangan sudah dibooking pada tanggal/waktu tersebut.');
        }

        // Q-SAR-02: cek bentrok dengan jadwal perkuliahan (pola mingguan).
        if (\App\Models\JadwalKuliah::bentrok(
            (int) $request->ruangan_id,
            $request->tgl_mulai,
            $request->tgl_selesai,
            $request->jam_mulai,
            $request->jam_selesai,
        )) {
            return back()->withInput()->with('error', 'Waktu yang dipilih bentrok dengan jadwal perkuliahan di ruangan tersebut.');
        }

        $user = Auth::user();
        $isHima = $user->isHima();

        // Peminjaman ruangan HIMA diteruskan ke Prodi; Non-HIMA (UKM, BEM, BPM) melalui BKHM -> Sarpras
        $peminjaman = PeminjamanTempat::create([
            'user_id' => Auth::id(),
            'ruangan_id' => $request->ruangan_id,
            'nama_kegiatan' => $request->nama_kegiatan,
            'tgl_mulai' => $request->tgl_mulai,
            'tgl_selesai' => $request->tgl_selesai,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $request->jam_selesai,
            'deskripsi_kegiatan' => $request->deskripsi_kegiatan,
            'file_persetujuan_prodi' => null,
            'status_prodi' => $isHima ? 'pending' : null,
            'status_bkhm' => 'pending',
            'status_sarpras' => 'pending',
            'status_akhir' => $isHima ? 'Proses Prodi' : 'Proses BKHM',
        ]);

        // Auto-generate surat permohonan resmi ber-KOP ormawa dan tanda tangan digital
        $ruangan = MasterRuangan::find($request->ruangan_id);
        $namaRuangan = $ruangan ? $ruangan->nama_ruangan : 'Ruangan Kampus';
        $waktuFormatted = $request->tgl_mulai . ($request->tgl_mulai !== $request->tgl_selesai ? ' s/d ' . $request->tgl_selesai : '') . ' (' . $request->jam_mulai . ' - ' . $request->jam_selesai . ' WIB)';
        $nomorSurat = 'SP/' . strtoupper($user->singkatan ?: ($user->username ?: 'ORMAWA')) . '/' . date('m/Y') . '/' . str_pad($peminjaman->id, 3, '0', STR_PAD_LEFT);
        $namaKetua = $user->nama_ketua ?: $user->name;
        $nimKetua = $user->nim_ketua ?: ($user->nim ?: '-');

        $penandatanganList = [
            [
                'jenis'   => 'internal',
                'role'    => 'ketua',
                'nama'    => $namaKetua,
                'jabatan' => 'Ketua ' . ($user->nama_singkat ?? $user->name),
                'nim'     => $nimKetua,
            ],
        ];

        $tujuanSurat = $isHima
            ? 'Ketua Program Studi ' . ($user->effectiveProdi() ?? ($user->prodi ?? '-')) . ' (Pembina HIMA)'
            : 'Bagian Umum & Perlengkapan (Sarpras) / BKHM ITG';

        $letter = Letter::create([
            'user_id'         => $user->id,
            'peminjaman_id'   => $peminjaman->id,
            'peminjaman_type' => PeminjamanTempat::class,
            'type'            => 'permohonan',
            'nomor_surat'     => $nomorSurat,
            'perihal'         => 'Permohonan Peminjaman Ruangan - ' . $request->nama_kegiatan,
            'lampiran'        => '1 Berkas',
            'content'         => "Sehubungan dengan akan dilaksanakannya kegiatan {$request->nama_kegiatan}, kami memohon izin peminjaman sarana dan prasarana kampus berupa {$namaRuangan} pada {$waktuFormatted}.\n\nAlasan/Tujuan: " . ($request->deskripsi_kegiatan ?: $request->nama_kegiatan),
            'metadata'        => [
                'tujuan'             => $tujuanSurat,
                'lampiran'           => '1 Berkas',
                'nama_alat_tempat'   => $namaRuangan,
                'waktu_penggunaan'   => $waktuFormatted,
                'alasan_tujuan'      => $request->deskripsi_kegiatan ?: $request->nama_kegiatan,
                'kalimat_pembuka'    => 'Sehubungan dengan akan dilaksanakannya kegiatan ' . $request->nama_kegiatan . ', maka bersama surat ini kami mengajukan permohonan izin peminjaman ruangan kampus dengan rincian sebagai berikut:',
                'kalimat_penutup'    => 'Demikian surat permohonan ini kami sampaikan. Atas perhatian, dukungan, dan izin yang diberikan, kami ucapkan terima kasih.',
                'penandatangan'      => 'ketua',
                'penandatangan_list' => $penandatanganList,
            ],
        ]);

        DigitalSignatureService::signMany($letter, $penandatanganList, $user);

        if ($isHima) {
            \App\Services\NotifikasiService::kirimKeProdiPengusul($user, 'Peminjaman ruangan HIMA diajukan oleh ' . $user->name . ': "' . $request->nama_kegiatan . '".');
            return redirect()->route('peminjaman.tempat.index')->with('success', 'Pengajuan peminjaman ruangan HIMA berhasil dikirim ke Program Studi Anda untuk persetujuan.');
        }

        \App\Services\NotifikasiService::kirimKeRole('bkhm', 'Peminjaman ruangan baru diajukan oleh ' . $user->name . ': "' . $request->nama_kegiatan . '".');
        return redirect()->route('peminjaman.tempat.index')->with('success', 'Pengajuan peminjaman ruangan berhasil dikirim dan menunggu konfirmasi BKHM.');
    }

    // Form pinjam barang
    public function createBarang()
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $barangs = MasterBarang::where('status_aktif', true)->where('stok_tersedia', '>', 0)->get();
        return view('peminjaman.create_barang', compact('barangs'));
    }

    // Store pinjam barang
    public function storeBarang(Request $request)
    {
        if ($res = $this->checkHimaAccess()) return $res;

        $rules = [
            'nama_kegiatan' => 'required|string|max:255',
            'tgl_mulai' => 'required|date|after_or_equal:today',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
            'barang_id' => 'required|array|min:1',
            'qty' => 'required|array|min:1',
            'file_persetujuan_prodi' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:5120',
        ];

        $request->validate($rules);

        $kebutuhan = [];
        foreach ($request->barang_id as $key => $id_barang) {
            if (isset($request->qty[$key]) && $request->qty[$key] > 0) {
                $barang = MasterBarang::find($id_barang);
                if ($barang && ! $barang->boleh_dibawa_keluar) {
                    return back()->withInput()->with('error', 'Barang ' . $barang->nama_barang . ' tidak boleh dibawa keluar kampus.');
                }
                if ($barang && $barang->stok_tersedia >= $request->qty[$key]) {
                    $kebutuhan[] = [
                        'id_barang' => $id_barang,
                        'nama_barang' => $barang->nama_barang,
                        'qty' => $request->qty[$key]
                    ];
                } else {
                    return back()->withInput()->with('error', 'Stok untuk barang ' . ($barang->nama_barang ?? 'tidak diketahui') . ' tidak mencukupi.');
                }
            }
        }

        if (empty($kebutuhan)) {
            return back()->withInput()->with('error', 'Harap pilih minimal 1 barang dengan quantity > 0.');
        }

        $user = Auth::user();
        $isHima = $user->isHima();

        // Peminjaman barang/alat HIMA diteruskan ke Prodi; Non-HIMA (UKM, BEM, BPM) melalui BKHM -> Sarpras
        $peminjaman = PeminjamanBarang::create([
            'user_id' => Auth::id(),
            'nama_kegiatan' => $request->nama_kegiatan,
            'tgl_mulai' => $request->tgl_mulai,
            'tgl_selesai' => $request->tgl_selesai,
            'kebutuhan_barang' => $kebutuhan,
            'file_persetujuan_prodi' => null,
            'status_prodi' => $isHima ? 'pending' : null,
            'status_bkhm' => 'pending',
            'status_sarpras' => 'pending',
            'status_akhir' => $isHima ? 'Proses Prodi' : 'Proses BKHM',
        ]);

        // Auto-generate surat permohonan resmi ber-KOP ormawa dan tanda tangan digital
        $daftarBarangStr = collect($kebutuhan)->map(fn($k) => $k['nama_barang'] . ' (' . $k['qty'] . ' unit)')->implode(', ');
        $waktuFormatted = $request->tgl_mulai . ($request->tgl_mulai !== $request->tgl_selesai ? ' s/d ' . $request->tgl_selesai : '');
        $nomorSurat = 'SP/' . strtoupper($user->singkatan ?: ($user->username ?: 'ORMAWA')) . '/' . date('m/Y') . '/' . str_pad($peminjaman->id, 3, '0', STR_PAD_LEFT);
        $namaKetua = $user->nama_ketua ?: $user->name;
        $nimKetua = $user->nim_ketua ?: ($user->nim ?: '-');

        $penandatanganList = [
            [
                'jenis'   => 'internal',
                'role'    => 'ketua',
                'nama'    => $namaKetua,
                'jabatan' => 'Ketua ' . ($user->nama_singkat ?? $user->name),
                'nim'     => $nimKetua,
            ],
        ];

        $tujuanSurat = $isHima
            ? 'Ketua Program Studi ' . ($user->effectiveProdi() ?? ($user->prodi ?? '-')) . ' (Pembina HIMA)'
            : 'Bagian Umum & Perlengkapan (Sarpras) / BKHM ITG';

        $letter = Letter::create([
            'user_id'         => $user->id,
            'peminjaman_id'   => $peminjaman->id,
            'peminjaman_type' => PeminjamanBarang::class,
            'type'            => 'permohonan',
            'nomor_surat'     => $nomorSurat,
            'perihal'         => 'Permohonan Peminjaman Perlengkapan - ' . $request->nama_kegiatan,
            'lampiran'        => '1 Berkas',
            'content'         => "Sehubungan dengan akan dilaksanakannya kegiatan {$request->nama_kegiatan}, kami memohon izin peminjaman peralatan sarpras kampus berupa {$daftarBarangStr} pada rentang tanggal {$waktuFormatted}.\n\nAlasan/Tujuan: Pelaksanaan kegiatan {$request->nama_kegiatan}",
            'metadata'        => [
                'tujuan'             => $tujuanSurat,
                'lampiran'           => '1 Berkas',
                'nama_alat_tempat'   => $daftarBarangStr,
                'waktu_penggunaan'   => $waktuFormatted,
                'alasan_tujuan'      => 'Pelaksanaan kegiatan ' . $request->nama_kegiatan,
                'kalimat_pembuka'    => 'Sehubungan dengan akan diselenggarakannya kegiatan ' . $request->nama_kegiatan . ', dengan ini kami mengajukan permohonan peminjaman perlengkapan kampus dengan rincian sebagai berikut:',
                'kalimat_penutup'    => 'Demikian surat permohonan peminjaman ini kami sampaikan. Atas perhatian, bantuan, dan izin yang diberikan kami ucapkan terima kasih.',
                'penandatangan'      => 'ketua',
                'penandatangan_list' => $penandatanganList,
            ],
        ]);

        DigitalSignatureService::signMany($letter, $penandatanganList, $user);

        if ($isHima) {
            \App\Services\NotifikasiService::kirimKeProdiPengusul($user, 'Peminjaman barang/alat HIMA diajukan oleh ' . $user->name . ': "' . $request->nama_kegiatan . '".');
            return redirect()->route('peminjaman.barang.index')->with('success', 'Pengajuan peminjaman barang/alat HIMA berhasil dikirim ke Program Studi Anda untuk persetujuan.');
        }

        \App\Services\NotifikasiService::kirimKeRole('bkhm', 'Peminjaman barang baru diajukan oleh ' . $user->name . ': "' . $request->nama_kegiatan . '".');
        return redirect()->route('peminjaman.barang.index')->with('success', 'Pengajuan peminjaman barang berhasil dikirim dan menunggu konfirmasi BKHM.');
    }

    // Verifikasi (digunakan oleh Prodi untuk HIMA, serta BKHM & Sarpras untuk Non-HIMA)
    public function antrian()
    {
        $currentUser = Auth::user();
        $role = $currentUser->roles->first()->name;
        
        $antrian_tempat = collect();
        $antrian_barang = collect();
        $barangDipinjam = collect();

        if ($role === 'admin') {
            $antrian_tempat = PeminjamanTempat::with(['user', 'ruangan'])->latest()->get();
            $antrian_barang = PeminjamanBarang::with('user')->latest()->get();
            $barangDipinjam = PeminjamanBarang::with('user')->where('status_akhir', 'Sedang Digunakan')->latest()->get();
        } elseif ($role === 'prodi') {
            $antrian_tempat = PeminjamanTempat::where('status_prodi', 'pending')
                ->forProdiUser($currentUser)
                ->with(['user', 'ruangan'])
                ->latest()
                ->get();
            $antrian_barang = PeminjamanBarang::where('status_prodi', 'pending')
                ->forProdiUser($currentUser)
                ->with('user')
                ->latest()
                ->get();
        } elseif ($role === 'bkhm') {
            $antrian_tempat = PeminjamanTempat::whereNull('status_prodi')->where('status_bkhm', 'pending')->with(['user', 'ruangan'])->latest()->get();
            $antrian_barang = PeminjamanBarang::whereNull('status_prodi')->where('status_bkhm', 'pending')->with('user')->latest()->get();
        } elseif ($role === 'sarpras') {
            // Q-SAR-01: role Sarpras memproses peminjaman Non-HIMA yang sudah ACC BKHM serta HIMA yang sudah ACC Prodi.
            $antrian_tempat = PeminjamanTempat::where('status_sarpras', 'pending')
                ->where(function ($q) {
                    $q->where('status_prodi', 'disetujui')
                        ->orWhere(fn ($sub) => $sub->whereNull('status_prodi')->where('status_bkhm', 'disetujui'));
                })
                ->with(['user', 'ruangan'])
                ->latest()
                ->get();
            $antrian_barang = PeminjamanBarang::where('status_sarpras', 'pending')
                ->where(function ($q) {
                    $q->where('status_prodi', 'disetujui')
                        ->orWhere(fn ($sub) => $sub->whereNull('status_prodi')->where('status_bkhm', 'disetujui'));
                })
                ->with('user')
                ->latest()
                ->get();
            $barangDipinjam = PeminjamanBarang::with('user')->where('status_akhir', 'Sedang Digunakan')->latest()->get();
        }

        return view('peminjaman.verifikasi.index', compact('antrian_tempat', 'antrian_barang', 'barangDipinjam'));
    }

    public function prosesTempat(Request $request, PeminjamanTempat $peminjaman)
    {
        $currentUser = Auth::user();
        $role = $currentUser->roles->first()->name;
        $status = $request->aksi === 'setuju' ? 'disetujui' : 'ditolak';

        if ($role === 'prodi') {
            abort_unless($peminjaman->status_prodi === 'pending' && $currentUser->matchesProdiUser($peminjaman->user), 403, 'Anda tidak berhak memproses peminjaman ruangan HIMA ini.');

            $peminjaman->status_prodi = $status;
            $peminjaman->status_akhir = $status === 'ditolak' ? 'Ditolak Prodi' : 'Proses Sarpras';

            if ($status === 'ditolak') {
                $peminjaman->catatan_penolakan = $request->catatan;
                \App\Services\NotifikasiService::kirim($peminjaman->user_id, 'Permohonan peminjaman ruangan "' . $peminjaman->nama_kegiatan . '" ditolak oleh Kaprodi. Alasan: ' . ($request->catatan ?: '-'));
            } else {
                \App\Services\DigitalSignatureService::sign($peminjaman, $currentUser, 'prodi');
                \App\Services\NotifikasiService::kirim($peminjaman->user_id, 'Permohonan peminjaman ruangan "' . $peminjaman->nama_kegiatan . '" telah disetujui Kaprodi dan diteruskan ke Sarpras.');
                \App\Services\NotifikasiService::kirimKeRole('sarpras', 'Peminjaman ruangan HIMA "' . $peminjaman->nama_kegiatan . '" (' . ($peminjaman->ruangan?->nama_ruangan ?? '-') . ') dari ' . ($peminjaman->user?->name ?? 'HIMA') . ' telah disetujui Kaprodi dan menunggu verifikasi Sarpras.');
            }

            $peminjaman->save();
            return redirect()->back()->with('success', 'Verifikasi peminjaman tempat oleh Prodi berhasil disimpan.');
        }

        if ($role === 'bkhm') {
            abort_if(! empty($peminjaman->status_prodi), 403, 'Peminjaman fasilitas HIMA diproses melalui Program Studi ke Sarpras.');
            $peminjaman->status_bkhm = $status;
            $peminjaman->status_akhir = $status === 'ditolak' ? 'Ditolak BKHM' : 'Proses Sarpras';
        } elseif ($role === 'sarpras') {
            if (! empty($peminjaman->status_prodi)) {
                abort_unless($peminjaman->status_prodi === 'disetujui', 403, 'Peminjaman ruangan HIMA harus disetujui Program Studi terlebih dahulu.');
            } else {
                abort_unless($peminjaman->status_bkhm === 'disetujui', 403, 'Peminjaman ruangan harus disetujui BKHM terlebih dahulu.');
            }
            $peminjaman->status_sarpras = $status;
            $peminjaman->status_akhir = $status === 'ditolak' ? 'Ditolak Sarpras' : 'Selesai / Disetujui';
        }

        if ($status === 'ditolak') {
            $peminjaman->catatan_penolakan = $request->catatan;
        } else {
            \App\Services\DigitalSignatureService::sign($peminjaman, Auth::user(), $role);
        }

        $peminjaman->save();
        return redirect()->back()->with('success', 'Verifikasi peminjaman tempat berhasil disimpan.');
    }

    public function prosesBarang(Request $request, PeminjamanBarang $peminjaman)
    {
        $currentUser = Auth::user();
        $role = $currentUser->roles->first()->name;
        $status = $request->aksi === 'setuju' ? 'disetujui' : 'ditolak';

        if ($role === 'prodi') {
            abort_unless($peminjaman->status_prodi === 'pending' && $currentUser->matchesProdiUser($peminjaman->user), 403, 'Anda tidak berhak memproses peminjaman barang HIMA ini.');

            $peminjaman->status_prodi = $status;
            $peminjaman->status_akhir = $status === 'ditolak' ? 'Ditolak Prodi' : 'Proses Sarpras';

            if ($status === 'ditolak') {
                $peminjaman->catatan_penolakan = $request->catatan;
                \App\Services\NotifikasiService::kirim($peminjaman->user_id, 'Permohonan peminjaman barang/alat "' . $peminjaman->nama_kegiatan . '" ditolak oleh Kaprodi. Alasan: ' . ($request->catatan ?: '-'));
            } else {
                \App\Services\DigitalSignatureService::sign($peminjaman, $currentUser, 'prodi');
                \App\Services\NotifikasiService::kirim($peminjaman->user_id, 'Permohonan peminjaman barang/alat "' . $peminjaman->nama_kegiatan . '" telah disetujui Kaprodi dan diteruskan ke Sarpras.');
                \App\Services\NotifikasiService::kirimKeRole('sarpras', 'Peminjaman alat/barang HIMA "' . $peminjaman->nama_kegiatan . '" oleh ' . ($peminjaman->user?->name ?? 'HIMA') . ' telah disetujui Kaprodi dan menunggu verifikasi Sarpras.');
            }

            $peminjaman->save();
            return redirect()->back()->with('success', 'Verifikasi peminjaman barang oleh Prodi berhasil disimpan.');
        }

        if ($role === 'bkhm') {
            abort_if(! empty($peminjaman->status_prodi), 403, 'Peminjaman peralatan HIMA diproses melalui Program Studi ke Sarpras.');
            $peminjaman->status_bkhm = $status;
            $peminjaman->status_akhir = $status === 'ditolak' ? 'Ditolak BKHM' : 'Proses Sarpras';
        } elseif ($role === 'sarpras') {
            if (! empty($peminjaman->status_prodi)) {
                abort_unless($peminjaman->status_prodi === 'disetujui', 403, 'Peminjaman peralatan HIMA harus disetujui Program Studi terlebih dahulu.');
            } else {
                abort_unless($peminjaman->status_bkhm === 'disetujui', 403, 'Peminjaman peralatan harus disetujui BKHM terlebih dahulu.');
            }
            $peminjaman->status_sarpras = $status;
            $peminjaman->status_akhir = $status === 'ditolak' ? 'Ditolak Sarpras' : 'Sedang Digunakan';

            // BASE-06: stok berkurang saat barang divalidasi keluar oleh Sarpras.
            if ($status === 'disetujui') {
                foreach ($peminjaman->kebutuhan_barang as $item) {
                    $barang = MasterBarang::find($item['id_barang']);
                    if ($barang) {
                        $barang->decrement('stok_tersedia', $item['qty']);
                    }
                }
            }
        }

        if ($status === 'ditolak') {
            $peminjaman->catatan_penolakan = $request->catatan;
        } else {
            \App\Services\DigitalSignatureService::sign($peminjaman, Auth::user(), $role);
        }

        $peminjaman->save();
        return redirect()->back()->with('success', 'Verifikasi peminjaman barang berhasil disimpan.');
    }

    // BASE-06: validasi barang kembali & pemulihan stok (Sarpras)
    public function kembalikanBarang(PeminjamanBarang $peminjaman)
    {
        $role = Auth::user()->roles->first()->name;

        if (! in_array($role, ['sarpras', 'admin'])) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        if ($peminjaman->status_akhir !== 'Sedang Digunakan') {
            return redirect()->back()->with('error', 'Barang belum dalam status dipinjam atau sudah dikembalikan.');
        }

        foreach ($peminjaman->kebutuhan_barang as $item) {
            $barang = MasterBarang::find($item['id_barang']);
            if ($barang) {
                $barang->increment('stok_tersedia', $item['qty']);
            }
        }

        $peminjaman->status_akhir = 'Dikembalikan';
        $peminjaman->save();

        return redirect()->back()->with('success', 'Barang berhasil divalidasi kembali dan stok diperbarui.');
    }

    public function cetakTempat(PeminjamanTempat $peminjaman)
    {
        $user = Auth::user();
        $allowed = $peminjaman->user_id === $user->id
            || $user->hasAnyRole(['admin', 'bkhm', 'sarpras'])
            || ($user->hasRole('prodi') && $user->matchesProdiUser($peminjaman->user))
            || ($user->hasRole('dekanat') && $user->matchesDekanatUser($peminjaman->user));
        if (! $allowed) {
            abort(403);
        }

        $peminjaman->load(['user', 'ruangan']);
        $konfig = \App\Models\Konfigurasi::pluck('nilai_konfigurasi', 'nama_konfigurasi');

        $signatures = \App\Models\TandaTanganDigital::where('signable_type', get_class($peminjaman))
            ->where('signable_id', $peminjaman->id)
            ->latest()
            ->get();

        $signature = $signatures->firstWhere('role', 'sarpras') ?? $signatures->first();
        $prodiSignature = $signatures->firstWhere('role', 'prodi');

        if (! $signature && in_array($peminjaman->status_akhir, ['Selesai / Disetujui', 'Disetujui'])) {
            $signature = \App\Services\DigitalSignatureService::sign($peminjaman, Auth::user(), 'sarpras');
        }

        $qrCodeDataUri = $signature ? \App\Services\DigitalSignatureService::generateQrCodeDataUri($signature->verification_url, 120) : null;

        return view('peminjaman.cetak_tempat', compact('peminjaman', 'konfig', 'signature', 'prodiSignature', 'qrCodeDataUri'));
    }

    public function cetakBarang(PeminjamanBarang $peminjaman)
    {
        $user = Auth::user();
        $allowed = $peminjaman->user_id === $user->id
            || $user->hasAnyRole(['admin', 'bkhm', 'sarpras'])
            || ($user->hasRole('prodi') && $user->matchesProdiUser($peminjaman->user))
            || ($user->hasRole('dekanat') && $user->matchesDekanatUser($peminjaman->user));
        if (! $allowed) {
            abort(403);
        }

        $peminjaman->load('user');
        $konfig = \App\Models\Konfigurasi::pluck('nilai_konfigurasi', 'nama_konfigurasi');

        $signatures = \App\Models\TandaTanganDigital::where('signable_type', get_class($peminjaman))
            ->where('signable_id', $peminjaman->id)
            ->latest()
            ->get();

        $signature = $signatures->firstWhere('role', 'sarpras') ?? $signatures->first();
        $prodiSignature = $signatures->firstWhere('role', 'prodi');

        if (! $signature && in_array($peminjaman->status_akhir, ['Disetujui', 'Sedang Digunakan', 'Dikembalikan'])) {
            $signature = \App\Services\DigitalSignatureService::sign($peminjaman, Auth::user(), 'sarpras');
        }

        $qrCodeDataUri = $signature ? \App\Services\DigitalSignatureService::generateQrCodeDataUri($signature->verification_url, 120) : null;

        return view('peminjaman.cetak_barang', compact('peminjaman', 'konfig', 'signature', 'prodiSignature', 'qrCodeDataUri'));
    }
}

