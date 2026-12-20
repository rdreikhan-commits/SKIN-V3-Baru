<?php

namespace App\Services;

use App\Data\SatgasMatrixConfig;
use App\Models\Pengajuan;
use App\Models\SatgasRiskAssessment;
use Carbon\Carbon;

class SatgasRiskEngine
{
    /**
     * Evaluasi lengkap klasifikasi risiko Satgas PPKPT (R1-R5) sesuai alur 5 langkah:
     * 1. Pemeriksaan larangan (B01-B22, F23-F27, RK14-RK17) -> R5 override
     * 2. Kelengkapan & konsistensi -> tahan (bukan skor nol)
     * 3. Skor maksimum per 9 kelompok (J, T, L, F, PS, RK, TR, IN, E)
     * 4. Kategori akhir = max(kategori skor, batas minimum kelompok & BR001-BR036)
     * 5. Kontrol (pendamping, dokumen DOC01-DOC18 & K2, surat izin orang tua)
     */
    public function evaluate(array $input, bool $enforceControlHold = false): array
    {
        $identitas = $input['identitas'] ?? [];
        $waktu = $input['waktu'] ?? [];
        $lokasi = $input['lokasi'] ?? [];
        $peserta = $input['peserta'] ?? [];
        $pendamping = $input['pendamping'] ?? [];
        $dokumenFiles = $input['dokumen_files'] ?? [];

        // 1. Turunkan kode waktu T secara otomatis dari W01-W15 + gabungkan kode eksplisit
        $kodeJ = $this->normalizeCodes($input['kode_j'] ?? [], array_keys(SatgasMatrixConfig::jenisKegiatan()));
        $kodeT = $this->deriveWaktuCodes($waktu, $input['kode_t'] ?? []);
        $kodeL = $this->normalizeCodes($input['kode_l'] ?? [], array_keys(SatgasMatrixConfig::lokasi()));
        $kodeF = $this->normalizeCodes($input['kode_f'] ?? [], array_keys(SatgasMatrixConfig::aktivitasFisik()));
        $kodePS = $this->derivePesertaCodes($peserta, $identitas, $input['kode_ps'] ?? []);
        $kodeRK = $this->normalizeCodes($input['kode_rk'] ?? [], array_keys(SatgasMatrixConfig::relasiKuasa()));
        $kodeTR = $this->normalizeCodes($input['kode_tr'] ?? [], array_keys(SatgasMatrixConfig::transportasi()));

        $menginapStatus = $waktu['menginap'] ?? 'tidak';
        $kodeIN = $menginapStatus === 'ya'
            ? $this->normalizeCodes($input['kode_in'] ?? [], array_keys(SatgasMatrixConfig::menginap()))
            : [];

        $kodeE = $this->normalizeCodes($input['kode_e'] ?? [], array_keys(SatgasMatrixConfig::mitra()));
        if (empty($kodeE)) {
            $kodeE = ['E01'];
        }

        // Normalisasi checklist unsur terlarang B01-B22
        $jawabanB = [];
        foreach (array_keys(SatgasMatrixConfig::unsurTerlarang()) as $bCode) {
            $val = $input['jawaban_b'][$bCode] ?? 'tidak';
            $jawabanB[$bCode] = in_array($val, ['ya', 'tidak', 'belum_tahu'], true) ? $val : 'belum_tahu';
        }

        // ==========================================================
        // LANGKAH 1: PEMERIKSAAN LARANGAN -> R5 (OVERRIDE)
        // ==========================================================
        $laranganAlasan = [];
        foreach ($jawabanB as $bCode => $ans) {
            if ($ans === 'ya') {
                $laranganAlasan[] = "{$bCode}: " . (SatgasMatrixConfig::unsurTerlarang()[$bCode] ?? 'Unsur terlarang');
            }
        }
        foreach (['F23', 'F24', 'F25', 'F26', 'F27'] as $fBan) {
            if (in_array($fBan, $kodeF, true)) {
                $laranganAlasan[] = "{$fBan}: " . (SatgasMatrixConfig::aktivitasFisik()[$fBan]['label'] ?? 'Aktivitas terlarang');
            }
        }
        foreach (['RK14', 'RK15', 'RK16', 'RK17'] as $rkBan) {
            if (in_array($rkBan, $kodeRK, true)) {
                $laranganAlasan[] = "{$rkBan}: " . (SatgasMatrixConfig::relasiKuasa()[$rkBan]['label'] ?? 'Relasi kuasa terlarang');
            }
        }
        if (in_array('IN11', $kodeIN, true) && ! empty($input['in11_kekerasan'])) {
            $laranganAlasan[] = 'IN11: Pemaksaan berbagi ruang tanpa privasi (unsur kekerasan)';
        }

        $diblokirLarangan = ! empty($laranganAlasan);

        // ==========================================================
        // LANGKAH 2: PEMERIKSAAN KELENGKAPAN & KONSISTENSI
        // ==========================================================
        $alasanTahan = [];
        $statusKelayakan = 'lolos';
        $pemicuBr = [];

        foreach ($jawabanB as $bCode => $ans) {
            if ($ans === 'belum_tahu') {
                $alasanTahan[] = "Pertanyaan unsur terlarang {$bCode} berstatus belum diketahui.";
                $this->addBr($pemicuBr, 'BR033');
            }
        }

        if ($menginapStatus === 'belum_diketahui') {
            $alasanTahan[] = 'Status menginap (W13) masih belum diketahui.';
            $this->addBr($pemicuBr, 'BR033');
        }

        if (in_array('T15', $kodeT, true)) {
            $alasanTahan[] = 'Waktu kegiatan (T15) belum ditentukan.';
            $this->addBr($pemicuBr, 'BR033');
        }

        if (in_array('L99', $kodeL, true)) {
            $alasanTahan[] = 'Lokasi kegiatan (L99) belum teridentifikasi.';
            $this->addBr($pemicuBr, 'BR026');
        }

        $belumLengkapCodes = [
            'TR13' => 'Manifest transportasi belum tersedia (TR13).',
            'IN04' => 'Pembagian kamar menginap belum ditentukan (IN04).',
            'IN07' => 'Pendamping institusi untuk kegiatan menginap belum tersedia (IN07).',
            'IN08' => 'Pengawasan malam belum tersedia (IN08).',
            'E13' => 'Identitas pihak eksternal belum diketahui (E13).',
        ];
        foreach ($belumLengkapCodes as $code => $msg) {
            if ($this->hasAnyCode([$code], $kodeTR, $kodeIN, $kodeE)) {
                $alasanTahan[] = $msg;
                $this->addBr($pemicuBr, 'BR022');
            }
        }

        $revisiCodes = [
            'T14' => 'Jadwal istirahat tidak memadai (T14) — perlu revisi.',
            'PS13' => 'Kebutuhan aksesibilitas peserta belum dipenuhi (PS13) — perlu revisi.',
            'TR14' => 'Kapasitas atau keselamatan transportasi tidak memenuhi (TR14) — perlu revisi.',
            'TR15' => 'Tidak ada mekanisme pulang aman (TR15) — perlu revisi.',
            'IN05' => 'Privasi kamar tidak memadai (IN05) — perlu revisi.',
            'IN06' => 'Toilet tidak menjamin privasi (IN06) — perlu revisi.',
            'IN09' => 'Akses komunikasi darurat tidak ada (IN09) — perlu revisi.',
            'IN10' => 'Jadwal istirahat menginap tidak layak (IN10) — perlu revisi.',
            'IN11' => 'Pemaksaan berbagi ruang tanpa privasi (IN11) — perlu revisi.',
            'IN12' => 'Akses kamar tidak terkendali (IN12) — perlu revisi.',
        ];
        $hasRevisi = false;
        foreach ($revisiCodes as $code => $msg) {
            if ($this->hasAnyCode([$code], $kodeT, $kodePS, $kodeTR, $kodeIN)) {
                $alasanTahan[] = $msg;
                $hasRevisi = true;
                $this->addBr($pemicuBr, 'BR027');
            }
        }

        $hasDitangguhkan = false;
        if (in_array('E14', $kodeE, true)) {
            $alasanTahan[] = 'Mitra eksternal menolak komitmen PPKPT yang dipersyaratkan (E14).';
            $hasDitangguhkan = true;
            $this->addBr($pemicuBr, 'BR033');
        }

        // Konsistensi A13 (keikutsertaan) vs P12 (keikutsertaan_wajib)
        if (! empty($identitas['keikutsertaan']) && isset($peserta['keikutsertaan_wajib']) && $peserta['keikutsertaan_wajib'] !== '') {
            $a13 = $identitas['keikutsertaan'];
            $p12 = $peserta['keikutsertaan_wajib'];
            if (($a13 === 'sukarela' && $p12 === 'ya') || (in_array($a13, ['wajib_akademik', 'wajib_organisasi'], true) && $p12 === 'tidak')) {
                $alasanTahan[] = 'Data keikutsertaan (A13) tidak konsisten dengan status wajib peserta (P12).';
                $this->addBr($pemicuBr, 'BR033');
            }
        }

        if (! empty($input['rundown_belum_lengkap'])) {
            $alasanTahan[] = 'Rundown kegiatan belum lengkap (BR025).';
            $this->addBr($pemicuBr, 'BR025');
        }

        // ==========================================================
        // LANGKAH 3: HITUNG SKOR MAKSIMUM 9 KELOMPOK
        // ==========================================================
        $skorKelompok = [
            'J'  => $this->maxGroupScore($kodeJ, SatgasMatrixConfig::jenisKegiatan()),
            'T'  => $this->maxGroupScore($kodeT, SatgasMatrixConfig::waktu()),
            'L'  => $this->maxGroupScore($kodeL, SatgasMatrixConfig::lokasi()),
            'F'  => $this->maxGroupScore($kodeF, SatgasMatrixConfig::aktivitasFisik()),
            'PS' => $this->maxGroupScore($kodePS, SatgasMatrixConfig::peserta()),
            'RK' => $this->maxGroupScore($kodeRK, SatgasMatrixConfig::relasiKuasa()),
            'TR' => $this->maxGroupScore($kodeTR, SatgasMatrixConfig::transportasi()),
            'IN' => $menginapStatus === 'ya' ? $this->maxGroupScore($kodeIN, SatgasMatrixConfig::menginap()) : 0,
            'E'  => $this->maxGroupScore($kodeE, SatgasMatrixConfig::mitra()),
        ];

        $skorTotal = array_sum($skorKelompok);
        $kategoriSkor = $this->categoryFromScore($skorTotal);

        if ($skorTotal >= 60) {
            $this->addBr($pemicuBr, 'BR018');
        } elseif ($skorTotal >= 30) {
            $this->addBr($pemicuBr, 'BR019');
        } elseif ($skorTotal >= 15) {
            $this->addBr($pemicuBr, 'BR020');
        } else {
            $this->addBr($pemicuBr, 'BR021');
        }

        // ==========================================================
        // LANGKAH 4: KATEGORI AKHIR = MAX(SKOR, MIN KELOMPOK, BR001-BR036)
        // ==========================================================
        $kategoriAkhir = $kategoriSkor;

        $groupDictionaries = [
            [$kodeJ, SatgasMatrixConfig::jenisKegiatan()],
            [$kodeT, SatgasMatrixConfig::waktu()],
            [$kodeL, SatgasMatrixConfig::lokasi()],
            [$kodeF, SatgasMatrixConfig::aktivitasFisik()],
            [$kodePS, SatgasMatrixConfig::peserta()],
            [$kodeRK, SatgasMatrixConfig::relasiKuasa()],
            [$kodeTR, SatgasMatrixConfig::transportasi()],
            [$kodeIN, SatgasMatrixConfig::menginap()],
            [$kodeE, SatgasMatrixConfig::mitra()],
        ];

        foreach ($groupDictionaries as [$codes, $dict]) {
            foreach ($codes as $code) {
                $minCat = $dict[$code]['min'] ?? null;
                if ($minCat && in_array($minCat, ['R1', 'R2', 'R3', 'R4'], true)) {
                    $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, $minCat);
                }
            }
        }

        // Evaluasi aturan BR spesifik (BR001-BR016, BR028, BR029)
        $isLuarKampus = $this->isLuarKampus($kodeL, $lokasi);
        $isLuarJam = $this->hasAnyCode(['T02', 'T03', 'T04', 'T05', 'T06'], $kodeT);
        $isHariNonOp = in_array('T07', $kodeT, true);
        $isMenginap = $menginapStatus === 'ya' || $this->hasAnyCode(['T11', 'T12'], $kodeT) || ! empty($kodeIN);
        $isSetelah21 = $this->hasAnyCode(['T05', 'T06', 'T13'], $kodeT);
        $isKaderisasi = $this->hasAnyCode(['J23', 'J24', 'J25', 'J26', 'J28'], $kodeJ) || in_array('PS09', $kodePS, true);
        $isOrientasiBaru = in_array('J27', $kodeJ, true) || in_array('PS08', $kodePS, true);
        $isFisikKhusus = $this->hasAnyCode(['F04', 'F05', 'F06', 'F07', 'F08', 'F09', 'F10', 'F19'], $kodeF);
        $isFisikTinggi = $this->hasAnyCode(['F11', 'F12', 'F13', 'F14', 'F15', 'F16', 'F17', 'F18', 'F20', 'F21', 'F22'], $kodeF)
            || $this->hasAnyCode(['J29', 'J30', 'J31', 'J33', 'J35', 'J37'], $kodeJ);

        if ($isLuarKampus) {
            $this->addBr($pemicuBr, 'BR001');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if ($isLuarJam) {
            $this->addBr($pemicuBr, 'BR002');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if ($isHariNonOp) {
            $this->addBr($pemicuBr, 'BR003');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if ($isFisikKhusus) {
            $this->addBr($pemicuBr, 'BR004');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if ($isMenginap) {
            $this->addBr($pemicuBr, 'BR005');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if ($isSetelah21) {
            $this->addBr($pemicuBr, 'BR006');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if ($isKaderisasi) {
            $this->addBr($pemicuBr, 'BR007');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if ($isOrientasiBaru) {
            $this->addBr($pemicuBr, 'BR008');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if ($isFisikTinggi) {
            $this->addBr($pemicuBr, 'BR009');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if (in_array('L21', $kodeL, true) || in_array('TR12', $kodeTR, true)) {
            $this->addBr($pemicuBr, 'BR010');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if (in_array('L22', $kodeL, true) || in_array('RK09', $kodeRK, true)) {
            $this->addBr($pemicuBr, 'BR011');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if ($this->hasAnyCode(['TR06', 'TR07'], $kodeTR)) {
            $this->addBr($pemicuBr, 'BR012');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if ($this->hasAnyCode(['RK08', 'RK09'], $kodeRK)) {
            $this->addBr($pemicuBr, 'BR013');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        $totalPeserta = $this->hitungTotalPeserta($peserta);
        if ($totalPeserta > 250 || $this->hasAnyCode(['PS06', 'PS07'], $kodePS)) {
            $this->addBr($pemicuBr, 'BR014');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if (in_array('E04', $kodeE, true)) {
            $this->addBr($pemicuBr, 'BR015');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if (in_array('PS10', $kodePS, true) || ((int) ($peserta['usia_di_bawah_18'] ?? 0) > 0)) {
            $this->addBr($pemicuBr, 'BR016');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }
        if (! empty($input['riwayat_insiden'])) {
            $this->addBr($pemicuBr, 'BR028');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R4');
        }
        if ($this->hasAnyCode(['J99', 'F99'], $kodeJ, $kodeF)) {
            $this->addBr($pemicuBr, 'BR029');
            $kategoriAkhir = SatgasMatrixConfig::maxCategory($kategoriAkhir, 'R3');
        }

        if ($diblokirLarangan) {
            $this->addBr($pemicuBr, 'BR017');
            $kategoriAkhir = 'R5';
            $statusKelayakan = 'diblokir';
        } elseif ($hasDitangguhkan) {
            $statusKelayakan = 'ditangguhkan';
        } elseif ($hasRevisi) {
            $statusKelayakan = 'revisi';
        } elseif (! empty($alasanTahan)) {
            $statusKelayakan = 'tahan_kelengkapan';
        }

        // ==========================================================
        // LANGKAH 5: KONTROL (PENDAMPING, DOKUMEN K1/K2, IZIN ORANG TUA)
        // ==========================================================
        $pendampingMin = match ($kategoriAkhir) {
            'R3' => max(1, (int) ceil(max(1, $totalPeserta) / 25)),
            'R4' => max(2, (int) ceil(max(1, $totalPeserta) / 20)),
            'R2' => 1,
            default => 0,
        };

        $pendampingList = $pendamping['daftar'] ?? [];
        $pendampingSahAktual = 0;
        if (! empty($pendampingList) && is_array($pendampingList)) {
            foreach ($pendampingList as $pItem) {
                $unsur = $pItem['unsur'] ?? 'dosen';
                $statusSt = $pItem['status_surat_tugas'] ?? 'sah';
                // Mahasiswa dapat menjadi tambahan, bukan pengganti pendamping sah institusi (I2)
                if (in_array($unsur, ['dosen', 'tendik', 'tenaga_kompeten'], true) && $statusSt === 'sah') {
                    $pendampingSahAktual++;
                }
            }
        } elseif (isset($pendamping['jumlah_sah'])) {
            $pendampingSahAktual = (int) $pendamping['jumlah_sah'];
        } elseif (($pendamping['tersedia'] ?? 'tidak') === 'ya') {
            $statusSt = $pendamping['status_surat_tugas'] ?? 'belum_terbit';
            if ($statusSt === 'sah') {
                $pendampingSahAktual = max(1, (int) ($pendamping['jumlah_institusi'] ?? 1));
            }
        }

        $pendampingMemadai = true;
        if (in_array($kategoriAkhir, ['R3', 'R4'], true)) {
            if ($pendampingSahAktual < $pendampingMin) {
                $pendampingMemadai = false;
                $this->addBr($pemicuBr, 'BR023');
                if ($enforceControlHold && $statusKelayakan === 'lolos') {
                    $statusKelayakan = 'tahan_kelengkapan';
                    $alasanTahan[] = "Jumlah pendamping institusi sah ({$pendampingSahAktual}) kurang dari ketentuan minimum ({$pendampingMin} orang) untuk kategori {$kategoriAkhir}.";
                }
            }
            if (($pendamping['tersedia'] ?? '') === 'ya' && ($pendamping['status_surat_tugas'] ?? '') === 'tidak_berlaku') {
                $pendampingMemadai = false;
                $this->addBr($pemicuBr, 'BR024');
                if ($enforceControlHold && $statusKelayakan === 'lolos') {
                    $statusKelayakan = 'tahan_kelengkapan';
                    $alasanTahan[] = 'Status surat tugas pendamping tidak berlaku / tidak sah (BR024).';
                }
            }
        }

        // Aturan hasil rapat: kegiatan di luar kampus ITG atau Sabtu-Minggu wajib 1 struktural ITG + 1 mahasiswa BEM/BPM
        $butuhPendampingStrukturalDanBemBpm = $isLuarKampus || $isHariNonOp;

        // Syarat surat izin orang tua: peserta < 18 tahun, R4, menginap, atau skor >= 30 di luar kampus
        $butuhIzinOrangTua = in_array('PS10', $kodePS, true)
            || ((int) ($peserta['usia_di_bawah_18'] ?? 0) > 0)
            || $kategoriAkhir === 'R4'
            || ($skorTotal >= 30 && ($isLuarKampus || $isMenginap));

        // Dokumen K1 & K2 yang aktif
        $dokumenWajib = $this->resolveRequiredDocuments($kategoriAkhir, [
            'luar_kampus' => $isLuarKampus,
            'luar_jam_operasional' => $isLuarJam || $isHariNonOp,
            'aktivitas_fisik' => $isFisikKhusus,
            'fisik_berisiko_tinggi' => $isFisikTinggi,
            'menginap' => $isMenginap,
            'kaderisasi' => $isKaderisasi || $isOrientasiBaru,
            'transportasi_bersama' => $this->hasAnyCode(['TR03', 'TR04', 'TR05', 'TR06', 'TR07', 'TR09', 'TR10', 'TR11', 'TR12'], $kodeTR),
            'mitra' => ! empty(array_diff($kodeE, ['E01'])),
            'peserta_anak' => $butuhIzinOrangTua,
            'akomodasi_khusus' => ($peserta['kebutuhan_akomodasi'] ?? 'tidak') === 'ya',
            'lokasi_terpencil' => in_array('L21', $kodeL, true) || in_array('TR12', $kodeTR, true),
            'riwayat_insiden' => ! empty($input['riwayat_insiden']),
        ]);

        $hasDigitalPakta = ! empty($input['has_digital_pakta'])
            || (
                ! empty($input['pakta_digital_otomatis'])
                && ! empty($input['pernyataan_ketua_org']['disetujui'])
                && ! empty($input['pernyataan_ketua_pelaksana']['disetujui'])
            );

        if ($enforceControlHold && in_array($kategoriAkhir, ['R3', 'R4'], true)) {
            if (empty($dokumenFiles['file_pakta_ppks']) && empty($input['has_file_pakta_ppks']) && ! $hasDigitalPakta) {
                $this->addBr($pemicuBr, 'BR022');
                $alasanTahan[] = 'Pakta Integritas panitia (DOC06) wajib diunggah atau diterbitkan secara digital untuk kategori ' . $kategoriAkhir . '.';
                if ($statusKelayakan === 'lolos') {
                    $statusKelayakan = 'tahan_kelengkapan';
                }
            }
            if ($butuhIzinOrangTua && empty($dokumenFiles['file_izin_orang_tua']) && empty($input['has_file_izin_orang_tua'])) {
                $this->addBr($pemicuBr, 'BR022');
                $alasanTahan[] = 'Surat izin orang tua / wali peserta wajib diunggah karena melewati ambang risiko / menginap / peserta di bawah 18 tahun.';
                if ($statusKelayakan === 'lolos') {
                    $statusKelayakan = 'tahan_kelengkapan';
                }
            }
        }

        $perluSatgasReview = in_array($kategoriAkhir, ['R3', 'R4'], true);
        $perluNotifikasiSatgas = $kategoriAkhir === 'R2';

        return [
            'versi_matriks' => SatgasMatrixConfig::VERSI_MATRIKS,
            'versi_form' => SatgasMatrixConfig::VERSI_FORM,
            'kode_j' => $kodeJ,
            'kode_t' => $kodeT,
            'kode_l' => $kodeL,
            'kode_f' => $kodeF,
            'kode_ps' => $kodePS,
            'kode_rk' => $kodeRK,
            'kode_tr' => $kodeTR,
            'kode_in' => $kodeIN,
            'kode_e' => $kodeE,
            'jawaban_b' => $jawabanB,
            'skor_kelompok' => $skorKelompok,
            'skor_total' => $skorTotal,
            'kategori_skor' => $kategoriSkor,
            'kategori_akhir' => $kategoriAkhir,
            'status_kelayakan' => $statusKelayakan,
            'pemicu_br' => array_values($pemicuBr),
            'alasan_tahan' => array_values(array_unique($alasanTahan)),
            'larangan_alasan' => $laranganAlasan,
            'perlu_satgas_review' => $perluSatgasReview,
            'perlu_notifikasi_satgas' => $perluNotifikasiSatgas,
            'diblokir_larangan' => $diblokirLarangan,
            'butuh_izin_orang_tua' => $butuhIzinOrangTua,
            'kontrol_status' => [
                'total_peserta' => $totalPeserta,
                'pendamping_min' => $pendampingMin,
                'pendamping_aktual' => $pendampingSahAktual,
                'pendamping_memadai' => $pendampingMemadai,
                'butuh_pendamping_struktural_dan_bem_bpm' => $butuhPendampingStrukturalDanBemBpm,
                'butuh_izin_orang_tua' => $butuhIzinOrangTua,
                'dokumen_matriks' => $dokumenWajib['matriks'],
                'lampiran_kondisional' => $dokumenWajib['kondisional'],
            ],
        ];
    }

    /**
     * Hitung hash substansi untuk mendeteksi perubahan data yang memicu penilaian ulang (BR030 / M2).
     */
    public function computeSubstanceHash(array $payload): string
    {
        $relevant = [
            'tanggal_mulai' => $payload['waktu']['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $payload['waktu']['tanggal_selesai'] ?? null,
            'jam_mulai' => $payload['waktu']['jam_mulai'] ?? null,
            'jam_selesai' => $payload['waktu']['jam_selesai'] ?? null,
            'menginap' => $payload['waktu']['menginap'] ?? null,
            'jumlah_malam' => $payload['waktu']['jumlah_malam'] ?? null,
            'kode_j' => $payload['kode_j'] ?? [],
            'kode_l' => $payload['kode_l'] ?? [],
            'kode_f' => $payload['kode_f'] ?? [],
            'kode_rk' => $payload['kode_rk'] ?? [],
            'kode_tr' => $payload['kode_tr'] ?? [],
            'kode_in' => $payload['kode_in'] ?? [],
            'kode_e' => $payload['kode_e'] ?? [],
            'total_peserta' => $this->hitungTotalPeserta($payload['peserta'] ?? []),
            'jawaban_b' => $payload['jawaban_b'] ?? [],
        ];

        return hash('sha256', json_encode($relevant));
    }

    /**
     * Simpan atau perbarui record SatgasRiskAssessment dan sinkronkan ringkasan di Pengajuan.
     */
    public function evaluateAndPersist(Pengajuan $pengajuan, array $input, bool $enforceControlHold = false): SatgasRiskAssessment
    {
        $result = $this->evaluate($input, $enforceControlHold);
        $newHash = $this->computeSubstanceHash($input);

        $existing = $pengajuan->satgasRiskAssessment;
        $substanceChanged = $existing && $existing->hash_substansi && $existing->hash_substansi !== $newHash;

        $data = [
            'versi_matriks' => $result['versi_matriks'],
            'versi_form' => $result['versi_form'],
            'identitas_json' => $input['identitas'] ?? null,
            'waktu_json' => $input['waktu'] ?? null,
            'lokasi_json' => $input['lokasi'] ?? null,
            'peserta_json' => $input['peserta'] ?? null,
            'pendamping_json' => $input['pendamping'] ?? null,
            'transportasi_json' => $input['transportasi'] ?? null,
            'mitra_json' => $input['mitra'] ?? null,
            'menginap_json' => $input['menginap'] ?? null,
            'kode_j' => $result['kode_j'],
            'kode_t' => $result['kode_t'],
            'kode_l' => $result['kode_l'],
            'kode_f' => $result['kode_f'],
            'kode_ps' => $result['kode_ps'],
            'kode_rk' => $result['kode_rk'],
            'kode_tr' => $result['kode_tr'],
            'kode_in' => $result['kode_in'],
            'kode_e' => $result['kode_e'],
            'jawaban_b' => $result['jawaban_b'],
            'uraian_j99' => $input['uraian_j99'] ?? null,
            'uraian_f99' => $input['uraian_f99'] ?? null,
            'skor_kelompok' => $result['skor_kelompok'],
            'skor_total' => $result['skor_total'],
            'kategori_skor' => $result['kategori_skor'],
            'kategori_akhir' => $result['kategori_akhir'],
            'status_kelayakan' => $result['status_kelayakan'],
            'pemicu_br' => $result['pemicu_br'],
            'alasan_tahan' => $result['alasan_tahan'],
            'kontrol_status' => $result['kontrol_status'],
            'perlu_satgas_review' => $result['perlu_satgas_review'],
            'perlu_notifikasi_satgas' => $result['perlu_notifikasi_satgas'],
            'diblokir_larangan' => $result['diblokir_larangan'],
            'butuh_izin_orang_tua' => $result['butuh_izin_orang_tua'],
            'hash_substansi' => $newHash,
        ];

        if (! empty($input['dokumen_files'])) {
            $data['dokumen_files'] = array_merge($existing?->dokumen_files ?? [], $input['dokumen_files']);
        }
        if (! empty($input['pernyataan_ketua_org'])) {
            $data['pernyataan_ketua_org'] = $input['pernyataan_ketua_org'];
        }
        if (! empty($input['pernyataan_ketua_pelaksana'])) {
            $data['pernyataan_ketua_pelaksana'] = $input['pernyataan_ketua_pelaksana'];
        }

        // BR030: jika substansi berubah setelah pernah ditelaah Satgas, reset hasil telaah agar dinilai ulang
        if ($substanceChanged && $existing->satgas_ditelaah_at) {
            $data['satgas_hasil'] = null;
            $data['satgas_ditelaah_at'] = null;
            $data['satgas_penelaah_id'] = null;
        }

        $assessment = SatgasRiskAssessment::updateOrCreate(
            ['pengajuan_id' => $pengajuan->id],
            $data
        );

        // Sinkronkan ringkasan di tabel pengajuan (perlu_satgas_ppks diisi otomatis oleh mesin, bukan centang manual)
        $pengajuan->update([
            'perlu_satgas_ppks' => $result['perlu_satgas_review'],
            'kategori_risiko' => $result['kategori_akhir'],
            'skor_risiko' => $result['skor_total'],
            'status_risiko' => $result['status_kelayakan'],
            'butuh_izin_orang_tua' => $result['butuh_izin_orang_tua'],
        ]);

        return $assessment;
    }

    /**
     * Turunkan kode waktu T01-T15 otomatis dari W01-W15 + jam operasional ITG (08.00-16.00).
     */
    public function deriveWaktuCodes(array $waktu, array $explicitCodes = []): array
    {
        $codes = $this->normalizeCodes($explicitCodes, array_keys(SatgasMatrixConfig::waktu()));

        $tglMulai = $waktu['tanggal_mulai'] ?? null;
        $tglSelesai = $waktu['tanggal_selesai'] ?? $tglMulai;
        $jamMulai = $waktu['jam_mulai'] ?? null;
        $jamSelesai = $waktu['jam_selesai'] ?? null;

        if (! empty($waktu['belum_ditentukan'])) {
            $codes[] = 'T15';
            return array_values(array_unique($codes));
        }

        if ($jamMulai && $jamSelesai) {
            $startMin = $this->toMinutes($jamMulai);
            $endMin = $this->toMinutes($jamSelesai);
            $opStart = $this->toMinutes(SatgasMatrixConfig::JAM_OPERASIONAL_MULAI); // 480 (08:00)
            $opEnd = $this->toMinutes(SatgasMatrixConfig::JAM_OPERASIONAL_SELESAI); // 960 (16:00)

            $withinOp = $startMin >= $opStart && $endMin <= $opEnd && $endMin >= $startMin;
            if ($withinOp) {
                $codes[] = 'T01';
            } else {
                if ($startMin < $opStart) {
                    if ($startMin < 300) { // 00:00 - 05:00
                        $codes[] = 'T06';
                    } else {
                        $codes[] = 'T02';
                    }
                }
                if ($endMin > $opEnd) {
                    if ($endMin <= 1080) { // <= 18:00
                        $codes[] = 'T03';
                    } elseif ($endMin <= 1260) { // <= 21:00
                        $codes[] = 'T04';
                    } else { // > 21:00 s.d. 23:59
                        $codes[] = 'T05';
                    }
                }
                if ($startMin >= 0 && $startMin < 300) {
                    $codes[] = 'T06';
                }
                if ($endMin > 0 && $endMin <= 300 && $endMin < $startMin) {
                    // Melewati tengah malam hingga 00.00-05.00
                    $codes[] = 'T06';
                }
            }

            // Durasi harian
            $durasiMenit = $endMin >= $startMin ? ($endMin - $startMin) : ((1440 - $startMin) + $endMin);
            if ($durasiMenit > 720) {
                $codes[] = 'T09';
            } elseif ($durasiMenit > 480) {
                $codes[] = 'T08';
            }
        } elseif (empty($codes)) {
            // Jika tidak ada jam dan tidak ada kode T eksplisit -> T15 (belum ditentukan)
            if (! $tglMulai) {
                $codes[] = 'T15';
            }
        }

        // Cek hari nonoperasional (Sabtu/Minggu atau flag eksplisit)
        if (! empty($waktu['hari_nonoperasional'])) {
            $codes[] = 'T07';
        } elseif ($tglMulai) {
            try {
                $start = Carbon::parse($tglMulai);
                $end = $tglSelesai ? Carbon::parse($tglSelesai) : $start->copy();
                $cursor = $start->copy();
                while ($cursor->lte($end)) {
                    if ($cursor->isWeekend()) {
                        $codes[] = 'T07';
                        break;
                    }
                    $cursor->addDay();
                }

                $daysDiff = $start->diffInDays($end);
                $menginap = $waktu['menginap'] ?? 'tidak';
                if ($daysDiff >= 1 && $menginap === 'tidak') {
                    $codes[] = 'T10';
                }
            } catch (\Throwable $e) {
                // Abaikan format tanggal invalid
            }
        }

        if (($waktu['menginap'] ?? 'tidak') === 'ya') {
            $malam = (int) ($waktu['jumlah_malam'] ?? 1);
            $codes[] = $malam > 1 ? 'T12' : 'T11';
        }

        if (! empty($waktu['perjalanan_setelah_21'])) {
            $codes[] = 'T13';
        }
        if (! empty($waktu['istirahat_tidak_memadai'])) {
            $codes[] = 'T14';
        }

        $codes = array_values(array_unique($codes));
        if (count($codes) > 1 && in_array('T01', $codes, true)) {
            $codes = array_values(array_diff($codes, ['T01']));
        }

        return $codes;
    }

    /**
     * Turunkan kode peserta PS01-PS13 dari P01-P16 & A13.
     */
    public function derivePesertaCodes(array $peserta, array $identitas = [], array $explicitCodes = []): array
    {
        $codes = $this->normalizeCodes($explicitCodes, array_keys(SatgasMatrixConfig::peserta()));
        $total = $this->hitungTotalPeserta($peserta);

        if ($total > 0) {
            if ($total <= 10) {
                $codes[] = 'PS01';
            } elseif ($total <= 30) {
                $codes[] = 'PS02';
            } elseif ($total <= 50) {
                $codes[] = 'PS03';
            } elseif ($total <= 100) {
                $codes[] = 'PS04';
            } elseif ($total <= 250) {
                $codes[] = 'PS05';
            } elseif ($total <= 500) {
                $codes[] = 'PS06';
            } else {
                $codes[] = 'PS07';
            }
        }

        if (! empty($peserta['mahasiswa_baru'])) {
            $codes[] = 'PS08';
        }
        if (! empty($peserta['calon_anggota'])) {
            $codes[] = 'PS09';
        }
        if ((int) ($peserta['usia_di_bawah_18'] ?? 0) > 0) {
            $codes[] = 'PS10';
        }
        if (($peserta['keikutsertaan_wajib'] ?? '') === 'ya' && ($identitas['sifat_kegiatan'] ?? '') !== 'akademik') {
            $codes[] = 'PS11';
        }
        if (! empty($peserta['tanpa_mekanisme_izin_keluar'])) {
            $codes[] = 'PS12';
        }
        if (! empty($peserta['aksesibilitas_tidak_dipenuhi'])) {
            $codes[] = 'PS13';
        }

        return array_values(array_unique($codes));
    }

    public function hitungTotalPeserta(array $peserta): int
    {
        if (isset($peserta['total_peserta']) && (int) $peserta['total_peserta'] > 0) {
            return (int) $peserta['total_peserta'];
        }

        return (int) ($peserta['mahasiswa_peserta'] ?? 0)
            + (int) ($peserta['mahasiswa_panitia'] ?? 0)
            + (int) ($peserta['dosen'] ?? 0)
            + (int) ($peserta['tendik'] ?? 0)
            + (int) ($peserta['eksternal'] ?? 0);
    }

    private function isLuarKampus(array $kodeL, array $lokasi): bool
    {
        if (isset($lokasi['dalam_area_kampus']) && $lokasi['dalam_area_kampus'] === 'tidak') {
            return true;
        }
        $dict = SatgasMatrixConfig::lokasi();
        foreach ($kodeL as $code) {
            if (! empty($dict[$code]['luar_kampus'])) {
                return true;
            }
        }

        return false;
    }

    private function maxGroupScore(array $codes, array $dictionary): int
    {
        $max = 0;
        foreach ($codes as $code) {
            $score = $dictionary[$code]['skor'] ?? null;
            if ($score !== null && $score > $max) {
                $max = (int) $score;
            }
        }

        return $max;
    }

    private function categoryFromScore(int $score): string
    {
        if ($score >= 60) {
            return 'R4';
        }
        if ($score >= 30) {
            return 'R3';
        }
        if ($score >= 15) {
            return 'R2';
        }

        return 'R1';
    }

    private function resolveRequiredDocuments(string $kategoriAkhir, array $triggers): array
    {
        $catKey = in_array($kategoriAkhir, ['R1', 'R2', 'R3', 'R4'], true) ? $kategoriAkhir : 'R4';
        $matriks = [];
        foreach (SatgasMatrixConfig::matriksDokumen() as $docCode => $doc) {
            $status = $doc[$catKey] ?? '-';
            if ($status !== '-') {
                $matriks[] = [
                    'kode' => $docCode,
                    'nama' => $doc['nama'],
                    'status' => $status,
                ];
            }
        }

        $kondisional = [];
        $k2 = SatgasMatrixConfig::lampiranKondisional();
        foreach ($triggers as $triggerKey => $active) {
            if ($active && isset($k2[$triggerKey])) {
                $kondisional[$triggerKey] = $k2[$triggerKey];
            }
        }

        return [
            'matriks' => $matriks,
            'kondisional' => $kondisional,
        ];
    }

    private function normalizeCodes(array $codes, array $allowed): array
    {
        $filtered = array_filter(array_map('strval', $codes), fn ($c) => in_array($c, $allowed, true));
        return array_values(array_unique($filtered));
    }

    private function hasAnyCode(array $needles, array ...$haystacks): bool
    {
        foreach ($haystacks as $haystack) {
            if (! empty(array_intersect($needles, $haystack))) {
                return true;
            }
        }
        return false;
    }

    private function addBr(array &$list, string $code): void
    {
        $rules = SatgasMatrixConfig::masterRules();
        if (! isset($list[$code]) && isset($rules[$code])) {
            $list[$code] = [
                'kode' => $code,
                'kondisi' => $rules[$code]['kondisi'],
                'ketentuan' => $rules[$code]['ketentuan'],
            ];
        }
    }

    private function toMinutes(string $hhmm): int
    {
        $parts = explode(':', trim($hhmm));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        return ($h * 60) + $m;
    }
}
