@php
    $user = $pengajuan->user;
    $isHima = $user && $user->isHima();
    $assessment = $pengajuan->satgasRiskAssessment;
    $identitas = $assessment?->identitas_json ?? [];
    $lokasi = $assessment?->lokasi_json ?? [];
    $waktu = $assessment?->waktu_json ?? [];
    $peserta = $assessment?->peserta_json ?? [];
    $kontrol = $assessment?->kontrol_status ?? [];

    $sigProdi = $pengajuan->tandaTanganProdi();
    $sigDekanat = $pengajuan->tandaTanganDekanat();
    $sigSatgas = $pengajuan->tandaTanganPpks();
    $sigBem = $pengajuan->tandaTanganDigitals->firstWhere('role', 'bem');
    $sigBpm = $pengajuan->tandaTanganDigitals->firstWhere('role', 'bpm');
    $sigBkhm = $pengajuan->tandaTanganDigitals->firstWhere('role', 'bkhm');
    $sigWr3 = $pengajuan->tandaTanganDigitals->firstWhere('role', 'wr3');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Izin Kegiatan Standar - {{ $pengajuan->nama_kegiatan }}</title>
    <style>
        @page { size: A4 portrait; margin: 11mm 16mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 10pt; line-height: 1.35; color: #111; margin: 0; padding: 0; }
        .judul { text-align: center; font-weight: bold; font-size: 12pt; text-decoration: underline; margin: 10px 0 3px 0; text-transform: uppercase; }
        .subjudul { text-align: center; font-size: 9pt; margin-bottom: 10px; color: #333; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9.5pt; }
        table.meta td { padding: 1.5px 4px; vertical-align: top; }
        .box { border: 1px solid #333; padding: 6px 9px; margin: 8px 0; background: #fafafa; font-size: 9.5pt; }
        .badge { display: inline-block; padding: 1px 6px; border: 1px solid #1e3a8a; font-size: 8.5pt; font-weight: bold; }
        .ttd-grid { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9pt; page-break-inside: avoid; }
        .ttd-grid tr { page-break-inside: avoid; }
        .ttd-grid td { width: 50%; vertical-align: top; padding: 7px 10px; text-align: center; border: 1px solid #cbd5e1; }
        .sig-role { font-weight: bold; font-size: 9pt; line-height: 1.25; color: #111; }
        .sig-sub { font-size: 8.5pt; color: #333; line-height: 1.25; margin-bottom: 4px; }
        .sig-qr-wrap { margin: 5px auto; text-align: center; height: 56px; }
        .sig-qr-img { display: inline; width: 52px; height: 52px; }
        .sig-pending-box { display: inline-block; margin-top: 14px; padding: 3px 8px; border: 1px dashed #94a3b8; font-size: 8pt; font-style: italic; color: #475569; }
        .sig-digital-ok { display: inline-block; margin-top: 10px; padding: 3px 8px; border: 1px solid #86efac; background: #f0fdf4; font-size: 8pt; color: #065f46; }
        .sig-name { font-weight: bold; text-decoration: underline; font-size: 9pt; color: #111; margin-top: 2px; }
        .sig-id { font-size: 8.5pt; color: #333; }
    </style>
</head>
<body>
    @if($user && $user->hasAnyRole(['ormawa', 'bem', 'bpm']))
        @include('generator.partials.kop-ormawa', ['user' => $user, 'isPdf' => true, 'pdf' => true])
    @else
        @include('generator.partials.kop', ['konfig' => $konfig, 'isPdf' => true, 'pdf' => true])
    @endif

    <div class="judul">SURAT PERMOHONAN &amp; PENGESAHAN IZIN KEGIATAN</div>
    <div class="subjudul">
        Skema SOTK: {{ $isHima ? 'HIMA (Dua Kamar: Prodi -> Dekanat -> Bendahara | Info BKHM & WR III)' : 'UKM / Ormawa (BEM -> BPM -> BKHM -> WR III)' }}
    </div>

    <table class="meta">
        <tr>
            <td style="width: 105px;">Nomor Surat</td>
            <td style="width: 10px;">:</td>
            <td>{{ $pengajuan->nomor_surat ?? ('IZIN/' . $pengajuan->unique_code . '/' . date('Y')) }}</td>
            <td style="text-align: right;">Garut, {{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td>Lampiran</td>
            <td>:</td>
            <td colspan="2">1 (Satu) Berkas Proposal / TOR / Rundown &amp; Identifikasi Risiko Satgas PPKPT</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td colspan="2"><strong>Permohonan Izin Penyelenggaraan Kegiatan: {{ $pengajuan->nama_kegiatan }}</strong></td>
        </tr>
    </table>

    <p style="text-align: justify; margin: 6px 0;">
        Dengan hormat, sehubungan dengan rencana pelaksanaan kegiatan organisasi kemahasiswaan di lingkungan Institut Teknologi Garut,
        bersama ini kami mengajukan permohonan izin penyelenggaraan kegiatan dengan rincian resmi sebagai berikut:
    </p>

    <table class="meta" style="margin-left: 8px;">
        <tr>
            <td style="width: 175px;">Penyelenggara / Organisasi</td>
            <td style="width: 10px;">:</td>
            <td><strong>{{ $user->name ?? '-' }}</strong> ({{ $isHima ? 'HIMA' : strtoupper($user->jenis_ormawa ?? 'UKM') }})</td>
        </tr>
        @if($isHima)
        <tr>
            <td>Program Studi / Fakultas</td>
            <td>:</td>
            <td>{{ $user->effectiveProdi() ?? ($user->prodi ?? '-') }} {{ $user->effectiveFakultas() ? ' / ' . $user->effectiveFakultas() : '' }}</td>
        </tr>
        @endif
        <tr>
            <td>Nama Kegiatan</td>
            <td>:</td>
            <td><strong>{{ $pengajuan->nama_kegiatan }}</strong></td>
        </tr>
        <tr>
            <td>Ketua Pelaksana / PJ</td>
            <td>:</td>
            <td>{{ $identitas['ketua_pelaksana'] ?? ($user->nama_ketua ?? '-') }} (Kontak: {{ $identitas['kontak'] ?? $pengajuan->kontak_pic_ppks ?? '-' }})</td>
        </tr>
        <tr>
            <td>Waktu Pelaksanaan</td>
            <td>:</td>
            <td>
                {{ $pengajuan->tanggal_mulai_kegiatan ? \Carbon\Carbon::parse($pengajuan->tanggal_mulai_kegiatan)->translatedFormat('d F Y') : '-' }}
                @if($pengajuan->tanggal_selesai_kegiatan && $pengajuan->tanggal_selesai_kegiatan != $pengajuan->tanggal_mulai_kegiatan)
                    s.d. {{ \Carbon\Carbon::parse($pengajuan->tanggal_selesai_kegiatan)->translatedFormat('d F Y') }}
                @endif
                @if(!empty($waktu['jam_mulai']) && !empty($waktu['jam_selesai']))
                    ({{ $waktu['jam_mulai'] }} – {{ $waktu['jam_selesai'] }} WIB)
                @endif
            </td>
        </tr>
        <tr>
            <td>Lokasi / Alamat</td>
            <td>:</td>
            <td>
                {{ $lokasi['nama_lokasi'] ?? ucwords(str_replace('_', ' ', $pengajuan->kategori_kegiatan ?? 'Dalam Kampus ITG')) }}
                @if(!empty($lokasi['alamat'])) — {{ $lokasi['alamat'] }} @endif
            </td>
        </tr>
        <tr>
            <td>Estimasi Jumlah Peserta</td>
            <td>:</td>
            <td>{{ $kontrol['total_peserta'] ?? ($peserta['total_peserta'] ?? '-') }} orang</td>
        </tr>
        @if(!empty($identitas['tujuan']))
        <tr>
            <td>Tujuan Singkat (TOR)</td>
            <td>:</td>
            <td>{{ $identitas['tujuan'] }}</td>
        </tr>
        @endif
        @if(!empty($identitas['rundown_ringkas']))
        <tr>
            <td>Ringkasan Rundown</td>
            <td>:</td>
            <td style="white-space: pre-line;">{{ $identitas['rundown_ringkas'] }}</td>
        </tr>
        @endif
    </table>

    @if($assessment)
    <div class="box">
        <strong>Hasil Klasifikasi Risiko Satgas PPKPT ({{ $assessment->versi_matriks }}):</strong>
        <span class="badge">{{ $assessment->kategori_akhir }} (Skor: {{ $assessment->skor_total }})</span><br>
        <span>Status Kelayakan: <strong>{{ strtoupper(str_replace('_', ' ', $assessment->status_kelayakan)) }}</strong></span>
        @if($assessment->butuh_izin_orang_tua)
            | <span>Lampiran Surat Izin Orang Tua: <strong>Wajib</strong></span>
        @endif
        @if($assessment->satgas_ditelaah_at)
            <br><span>Rekomendasi Satgas PPKPT: <strong>{{ strtoupper(str_replace('_', ' ', $assessment->satgas_hasil ?? '-')) }}</strong> (No: {{ $assessment->satgas_nomor_rekomendasi ?? '-' }})</span>
            @if($assessment->satgas_catatan_syarat)
                <br><span>Catatan / Syarat Mitigasi: {{ $assessment->satgas_catatan_syarat }}</span>
            @endif
        @endif
    </div>
    @endif

    <p style="text-align: justify; margin: 6px 0;">
        Demikian surat permohonan izin kegiatan ini kami sampaikan. Kami menyatakan seluruh data dan rundown yang dilampirkan benar serta berkomitmen menaati regulasi PPKPT dan tata tertib Institut Teknologi Garut.
    </p>

    <table class="ttd-grid">
        <tr>
            <td>
                <div class="sig-role">Pengusul / Pelaksana</div>
                <div class="sig-sub">Ketua {{ $user->name ?? 'Ormawa' }}</div>
                <div class="sig-qr-wrap">
                    @if(!empty($assessment?->pernyataan_ketua_org['disetujui']))
                        <span class="sig-digital-ok">Pernyataan Digital Disetujui<br>{{ \Carbon\Carbon::parse($assessment->pernyataan_ketua_org['waktu'])->format('d/m/Y H:i') }}</span>
                    @endif
                </div>
                <div class="sig-name">{{ $user->nama_ketua ?? $user->name }}</div>
                <div class="sig-id">NIM. {{ $user->nim_ketua ?? '-' }}</div>
            </td>
            <td>
                <div class="sig-role">Ketua Pelaksana Kegiatan</div>
                <div class="sig-sub">Panitia Pelaksana</div>
                <div class="sig-qr-wrap">
                    @if(!empty($assessment?->pernyataan_ketua_pelaksana['disetujui']))
                        <span class="sig-digital-ok">Pernyataan Digital Disetujui<br>{{ \Carbon\Carbon::parse($assessment->pernyataan_ketua_pelaksana['waktu'])->format('d/m/Y H:i') }}</span>
                    @endif
                </div>
                <div class="sig-name">{{ $identitas['ketua_pelaksana'] ?? ($user->nama_ketua ?? '-') }}</div>
                <div class="sig-id">NIM. {{ $identitas['nim_ketua_pelaksana'] ?? ($user->nim_ketua ?? '-') }}</div>
            </td>
        </tr>

        @if($isHima)
        <tr>
            <td>
                <div class="sig-role">Menyetujui, Pembina HIMA (Prodi)</div>
                <div class="sig-sub">Ketua Program Studi {{ $user->effectiveProdi() ?? ($user->prodi ?? '') }}</div>
                <div class="sig-qr-wrap">
                    @if($sigProdi)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigProdi->verification_url, 52) }}" alt="QR Prodi">
                    @else
                        <span class="sig-pending-box">Menunggu Verifikasi Kaprodi</span>
                    @endif
                </div>
                <div class="sig-name">{{ $sigProdi?->nama_penandatangan ?? '........................................' }}</div>
                <div class="sig-id">{{ $sigProdi?->identitas_formatted ?? 'NIDN. -' }}</div>
            </td>
            <td>
                <div class="sig-role">Menyetujui, Pimpinan Fakultas</div>
                <div class="sig-sub">Dekanat {{ $user->effectiveFakultas() ?? 'Fakultas' }}</div>
                <div class="sig-qr-wrap">
                    @if($sigDekanat)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigDekanat->verification_url, 52) }}" alt="QR Dekanat">
                    @else
                        <span class="sig-pending-box">Menunggu Verifikasi Dekanat</span>
                    @endif
                </div>
                <div class="sig-name">{{ $sigDekanat?->nama_penandatangan ?? '........................................' }}</div>
                <div class="sig-id">{{ $sigDekanat?->identitas_formatted ?? 'NIDN. -' }}</div>
            </td>
        </tr>
        @else
        <tr>
            <td>
                <div class="sig-role">Mengetahui, BEM ITG</div>
                <div class="sig-sub">Badan Eksekutif Mahasiswa</div>
                <div class="sig-qr-wrap">
                    @if($sigBem)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigBem->verification_url, 52) }}" alt="QR BEM">
                    @else
                        <span class="sig-pending-box">Menunggu Verifikasi BEM</span>
                    @endif
                </div>
                <div class="sig-name">{{ $sigBem?->nama_penandatangan ?? '........................................' }}</div>
                <div class="sig-id">{{ $sigBem?->identitas_formatted ?? 'NIM. -' }}</div>
            </td>
            <td>
                <div class="sig-role">Menyetujui, BPM ITG</div>
                <div class="sig-sub">Badan Perwakilan Mahasiswa</div>
                <div class="sig-qr-wrap">
                    @if($sigBpm)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigBpm->verification_url, 52) }}" alt="QR BPM">
                    @else
                        <span class="sig-pending-box">Menunggu Verifikasi BPM</span>
                    @endif
                </div>
                <div class="sig-name">{{ $sigBpm?->nama_penandatangan ?? '........................................' }}</div>
                <div class="sig-id">{{ $sigBpm?->identitas_formatted ?? 'NIM. -' }}</div>
            </td>
        </tr>
        @endif

        @if($sigSatgas || ($assessment && $assessment->requiresSatgasReview()))
        <tr>
            <td colspan="2">
                <div class="sig-role">Rekomendasi Aspek PPKPT — Satgas PPKPT ITG</div>
                <div class="sig-qr-wrap">
                    @if($sigSatgas)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigSatgas->verification_url, 52) }}" alt="QR Satgas">
                    @else
                        <span class="sig-pending-box">Menunggu Telaah &amp; Rekomendasi Tertulis Satgas PPKPT</span>
                    @endif
                </div>
                @if($sigSatgas)
                    <div class="sig-name">{{ $sigSatgas->nama_penandatangan }}</div>
                    <div class="sig-id">{{ $sigSatgas->identitas_formatted ?? 'NIDN. -' }} | No. Rekomendasi: {{ $assessment?->satgas_nomor_rekomendasi ?? '-' }} | Hasil: {{ strtoupper(str_replace('_', ' ', $assessment?->satgas_hasil ?? 'direkomendasikan')) }}</div>
                @endif
            </td>
        </tr>
        @endif

        <tr>
            <td>
                <div class="sig-role">{{ $isHima ? 'Diketahui (Informasi),' : 'Mengetahui, Kepala BKHM' }}</div>
                <div class="sig-sub">Biro Kemahasiswaan &amp; Hubungan Masyarakat</div>
                <div class="sig-qr-wrap">
                    @if($sigBkhm)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigBkhm->verification_url, 52) }}" alt="QR BKHM">
                    @elseif($isHima && $sigDekanat)
                        <span class="sig-digital-ok">Tembusan Resmi HIMA<br>Disampaikan sebagai informasi</span>
                    @else
                        <span class="sig-pending-box">{{ $isHima ? 'Info Setelah Pengesahan Dekanat' : 'Menunggu Konfirmasi BKHM' }}</span>
                    @endif
                </div>
                @php
                    $konfigPdf = \App\Models\Konfigurasi::pluck('nilai_konfigurasi', 'nama_konfigurasi');
                @endphp
                <div class="sig-name">{{ $sigBkhm?->nama_penandatangan ?? ($isHima ? ($konfigPdf['bkhm_nama'] ?? 'Kepala BKHM ITG') : '........................................') }}</div>
                <div class="sig-id">{{ $sigBkhm?->identitas_formatted ?? ($isHima ? (! empty($konfigPdf['bkhm_nidn']) ? 'NIDN. ' . $konfigPdf['bkhm_nidn'] : 'Tembusan Informasi Resmi') : 'NIDN. -') }}</div>
            </td>
            <td>
                <div class="sig-role">{{ $isHima ? 'Diketahui (Informasi),' : 'Menyetujui / Mengesahkan,' }} Wakil Rektor III</div>
                <div class="sig-sub">Bidang Kemahasiswaan &amp; Alumni</div>
                <div class="sig-qr-wrap">
                    @if($sigWr3)
                        <img class="sig-qr-img" width="52" height="52" src="{{ \App\Services\DigitalSignatureService::generateQrCodeDataUri($sigWr3->verification_url, 52) }}" alt="QR WR3">
                    @elseif($isHima && $sigDekanat)
                        <span class="sig-digital-ok">Tembusan Resmi WR III<br>Disampaikan sebagai informasi</span>
                    @else
                        <span class="sig-pending-box">{{ $isHima ? 'Info Setelah Pengesahan Dekanat' : 'Menunggu Pengesahan WR III' }}</span>
                    @endif
                </div>
                <div class="sig-name">{{ $sigWr3?->nama_penandatangan ?? ($isHima ? ($konfigPdf['wr3_nama'] ?? 'Wakil Rektor III ITG') : '........................................') }}</div>
                <div class="sig-id">{{ $sigWr3?->identitas_formatted ?? ($isHima ? (! empty($konfigPdf['wr3_nidn']) ? 'NIDN. ' . $konfigPdf['wr3_nidn'] : 'Tembusan Informasi Resmi') : 'NIDN. -') }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
