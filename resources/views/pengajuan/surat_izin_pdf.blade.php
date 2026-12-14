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
        @page { size: A4; margin: 16mm 18mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.45; color: #111; }
        .judul { text-align: center; font-weight: bold; font-size: 13pt; text-decoration: underline; margin: 14px 0 4px 0; text-transform: uppercase; }
        .subjudul { text-align: center; font-size: 10pt; margin-bottom: 14px; color: #333; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5pt; }
        table.meta td { padding: 2px 4px; vertical-align: top; }
        .box { border: 1px solid #333; padding: 8px 10px; margin: 10px 0; background: #fafafa; font-size: 10pt; }
        .ttd-grid { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 9.5pt; }
        .ttd-grid td { width: 50%; vertical-align: top; padding: 8px 10px; text-align: center; border: 1px solid #d1d5db; }
        .qr-img { width: 58px; height: 58px; margin: 4px auto; display: block; }
        .badge { display: inline-block; padding: 2px 6px; border: 1px solid #1e3a8a; font-size: 9pt; font-weight: bold; }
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
        Skema SOTK: {{ $isHima ? 'HIMA (Dua Kamar: Prodi & Dekanat -> BKHM & WR III Mengetahui)' : 'UKM / Ormawa (BEM -> BPM -> BKHM -> WR III)' }}
    </div>

    <table class="meta">
        <tr>
            <td style="width: 110px;">Nomor Surat</td>
            <td style="width: 12px;">:</td>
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

    <p style="text-align: justify; margin: 8px 0;">
        Dengan hormat, sehubungan dengan rencana pelaksanaan kegiatan organisasi kemahasiswaan di lingkungan Institut Teknologi Garut,
        bersama ini kami mengajukan permohonan izin penyelenggaraan kegiatan dengan rincian resmi sebagai berikut:
    </p>

    <table class="meta" style="margin-left: 10px;">
        <tr>
            <td style="width: 185px;">Penyelenggara / Organisasi</td>
            <td style="width: 12px;">:</td>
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
            <td>Ketua Pelaksana / Penanggung Jawab</td>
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

    <p style="text-align: justify; margin: 8px 0;">
        Demikian surat permohonan izin kegiatan ini kami sampaikan. Kami menyatakan seluruh data dan rundown yang dilampirkan benar serta berkomitmen menaati regulasi PPKPT dan tata tertib Institut Teknologi Garut.
    </p>

    <table class="ttd-grid">
        <tr>
            <td>
                <strong>Pengusul / Pelaksana</strong><br>
                Ketua {{ $user->name ?? 'Ormawa' }}<br>
                @if(!empty($assessment?->pernyataan_ketua_org['disetujui']))
                    <div style="font-size: 8.5pt; color: #065f46; margin: 6px 0;">
                        [Pernyataan Digital Disetujui: {{ \Carbon\Carbon::parse($assessment->pernyataan_ketua_org['waktu'])->format('d/m/Y H:i') }}]
                    </div>
                @else
                    <div style="height: 36px;"></div>
                @endif
                <strong><u>{{ $user->nama_ketua ?? $user->name }}</u></strong><br>
                NIM. {{ $user->nim_ketua ?? '-' }}
            </td>
            <td>
                <strong>Ketua Pelaksana Kegiatan</strong><br>
                Panitia Pelaksana<br>
                @if(!empty($assessment?->pernyataan_ketua_pelaksana['disetujui']))
                    <div style="font-size: 8.5pt; color: #065f46; margin: 6px 0;">
                        [Pernyataan Digital Disetujui: {{ \Carbon\Carbon::parse($assessment->pernyataan_ketua_pelaksana['waktu'])->format('d/m/Y H:i') }}]
                    </div>
                @else
                    <div style="height: 36px;"></div>
                @endif
                <strong><u>{{ $identitas['ketua_pelaksana'] ?? ($user->nama_ketua ?? '-') }}</u></strong><br>
                NIM. {{ $identitas['nim_ketua_pelaksana'] ?? ($user->nim_ketua ?? '-') }}
            </td>
        </tr>

        @if($isHima)
        <tr>
            <td>
                <strong>Menyetujui, Pembina HIMA (Prodi)</strong><br>
                Ketua Program Studi {{ $user->prodi ?? '' }}<br>
                @if($sigProdi)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigProdi->verification_url)) }}" alt="QR Prodi">
                    <strong><u>{{ $sigProdi->nama_penandatangan }}</u></strong><br>
                    {{ $sigProdi->identitas_formatted ?? 'NIDN. -' }}
                @else
                    <div style="height: 44px;"></div>
                    <em>(Menunggu Verifikasi Kaprodi)</em>
                @endif
            </td>
            <td>
                <strong>Menyetujui, Pimpinan Fakultas</strong><br>
                Dekanat {{ $user->effectiveFakultas() ?? 'Fakultas' }}<br>
                @if($sigDekanat)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigDekanat->verification_url)) }}" alt="QR Dekanat">
                    <strong><u>{{ $sigDekanat->nama_penandatangan }}</u></strong><br>
                    {{ $sigDekanat->identitas_formatted ?? 'NIDN. -' }}
                @else
                    <div style="height: 44px;"></div>
                    <em>(Menunggu Verifikasi Dekanat)</em>
                @endif
            </td>
        </tr>
        @else
        <tr>
            <td>
                <strong>Mengetahui, BEM ITG</strong><br>
                @if($sigBem)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigBem->verification_url)) }}" alt="QR BEM">
                    <strong><u>{{ $sigBem->nama_penandatangan }}</u></strong><br>
                    {{ $sigBem->identitas_formatted ?? 'NIM. -' }}
                @else
                    <div style="height: 44px;"></div>
                    <em>(Menunggu Verifikasi BEM)</em>
                @endif
            </td>
            <td>
                <strong>Menyetujui, BPM ITG</strong><br>
                @if($sigBpm)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigBpm->verification_url)) }}" alt="QR BPM">
                    <strong><u>{{ $sigBpm->nama_penandatangan }}</u></strong><br>
                    {{ $sigBpm->identitas_formatted ?? 'NIM. -' }}
                @else
                    <div style="height: 44px;"></div>
                    <em>(Menunggu Verifikasi BPM)</em>
                @endif
            </td>
        </tr>
        @endif

        <tr>
            <td>
                <strong>{{ $isHima ? 'Mengetahui,' : 'Menyetujui,' }} Kepala BKHM</strong><br>
                @if($sigBkhm)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigBkhm->verification_url)) }}" alt="QR BKHM">
                    <strong><u>{{ $sigBkhm->nama_penandatangan }}</u></strong><br>
                    {{ $sigBkhm->identitas_formatted ?? 'NIDN. -' }}
                @else
                    <div style="height: 44px;"></div>
                    <em>(Menunggu Konfirmasi BKHM)</em>
                @endif
            </td>
            <td>
                <strong>{{ $isHima ? 'Mengetahui,' : 'Menyetujui / Mengesahkan,' }} Wakil Rektor III</strong><br>
                @if($sigWr3)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigWr3->verification_url)) }}" alt="QR WR3">
                    <strong><u>{{ $sigWr3->nama_penandatangan }}</u></strong><br>
                    {{ $sigWr3->identitas_formatted ?? 'NIDN. -' }}
                @else
                    <div style="height: 44px;"></div>
                    <em>(Menunggu Pengesahan WR III)</em>
                @endif
            </td>
        </tr>

        @if($sigSatgas || ($assessment && $assessment->requiresSatgasReview()))
        <tr>
            <td colspan="2">
                <strong>Rekomendasi Aspek PPKPT — Satgas PPKPT ITG</strong><br>
                @if($sigSatgas)
                    <img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode(\App\Services\DigitalSignatureService::generateQrCodeSvg($sigSatgas->verification_url)) }}" alt="QR Satgas">
                    <strong><u>{{ $sigSatgas->nama_penandatangan }}</u></strong> ({{ $sigSatgas->identitas_formatted ?? 'NIDN. -' }})<br>
                    <span>No. Rekomendasi: {{ $assessment?->satgas_nomor_rekomendasi ?? '-' }} | Hasil: {{ strtoupper(str_replace('_', ' ', $assessment?->satgas_hasil ?? 'direkomendasikan')) }}</span>
                @else
                    <div style="height: 36px;"></div>
                    <em>(Menunggu Telaah &amp; Rekomendasi Tertulis Satgas PPKPT)</em>
                @endif
            </td>
        </tr>
        @endif
    </table>
</body>
</html>
