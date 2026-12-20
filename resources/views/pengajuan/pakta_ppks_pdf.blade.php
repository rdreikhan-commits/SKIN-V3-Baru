<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pakta Integritas PPKPT Digital - {{ $pengajuan->nama_kegiatan }}</title>
    <style>
        * { box-sizing: border-box; }
        @page { size: A4 portrait; margin: 16mm 20mm; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-inst { font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .header-sub { font-size: 9.5pt; font-weight: bold; color: #1e3a8a; margin-top: 2px; }
        .header-addr { font-size: 8pt; color: #4b5563; margin-top: 2px; }
        .title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin-top: 10px;
        }
        .doc-number {
            text-align: center;
            font-size: 9pt;
            color: #374151;
            margin-bottom: 14px;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9.5pt;
        }
        table.meta td {
            padding: 3px 4px;
            vertical-align: top;
        }
        table.meta td.label {
            width: 28%;
            font-weight: bold;
            color: #1f2937;
        }
        table.meta td.colon { width: 3%; text-align: center; }
        .clauses {
            margin: 10px 0 14px 0;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }
        .clauses ol {
            margin: 6px 0 0 18px;
            padding: 0;
        }
        .clauses li {
            margin-bottom: 5px;
            text-align: justify;
            font-size: 9.2pt;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .sig-table td {
            width: 50%;
            vertical-align: top;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
        }
        .sig-role {
            font-size: 9pt;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .sig-badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 4px;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            margin: 4px 0 6px 0;
        }
        .sig-badge-pending {
            display: inline-block;
            padding: 3px 8px;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 4px;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            margin: 4px 0 6px 0;
        }
        .sig-name { font-size: 9.5pt; font-weight: bold; text-decoration: underline; margin-top: 4px; }
        .sig-meta { font-size: 8pt; color: #475569; }
        .verify-box {
            margin-top: 14px;
            padding: 8px 10px;
            border: 1px dashed #64748b;
            background: #f1f5f9;
            font-size: 8pt;
            color: #334155;
        }
        .verify-table { width: 100%; border-collapse: collapse; }
        .verify-table td { vertical-align: middle; }
    </style>
</head>
<body>
    @php
        $identitas = $assessment->identitas_json ?? [];
        $lokasi = $assessment->lokasi_json ?? [];
        $org = $assessment->pernyataan_ketua_org ?? [];
        $pelaksana = $assessment->pernyataan_ketua_pelaksana ?? [];
        $docNo = 'DOC06-PPKPT/ITG/' . date('Y') . '/' . str_pad((string) $pengajuan->id, 4, '0', STR_PAD_LEFT);
    @endphp

    <div class="header">
        <div class="header-inst">{{ $konfig['nama_institusi'] ?? 'Institut Teknologi Garut (ITG)' }}</div>
        <div class="header-sub">SATGAS PENCEGAHAN DAN PENANGANAN KEKERASAN DI PERGURUAN TINGGI (PPKPT) &amp; KEMAHASISWAAN</div>
        <div class="header-addr">Sistem Informasi Kemahasiswaan Terintegrasi (SKIN ITG) • Jl. Mayor Syamsu No. 1, Garut</div>
    </div>

    <div class="title">Pakta Integritas Panitia &amp; Penyelenggara Kegiatan (DOC06)</div>
    <div class="doc-number">Nomor Dokumen Digital: <strong>{{ $docNo }}</strong></div>

    <p style="font-size: 9.5pt; text-align: justify; margin-bottom: 10px;">
        Dokumen ini diterbitkan secara otomatis dan sah secara digital melalui sistem SKIN ITG berdasarkan pernyataan komitmen resmi pimpinan organisasi mahasiswa dan panitia pelaksana sebelum pelaksanaan kegiatan berikut:
    </p>

    <table class="meta">
        <tr>
            <td class="label">Nama Kegiatan</td>
            <td class="colon">:</td>
            <td><strong>{{ $pengajuan->nama_kegiatan }}</strong></td>
        </tr>
        <tr>
            <td class="label">Organisasi Penyelenggara</td>
            <td class="colon">:</td>
            <td>{{ $pengajuan->user?->name ?? '-' }} ({{ strtoupper($pengajuan->user?->jenis_ormawa ?? 'ORMAWA') }})</td>
        </tr>
        @if($pengajuan->user?->fakultas || $pengajuan->user?->prodi)
        <tr>
            <td class="label">Fakultas / Program Studi</td>
            <td class="colon">:</td>
            <td>{{ $pengajuan->user?->fakultas ?? '-' }} / {{ $pengajuan->user?->prodi ?? '-' }}</td>
        </tr>
        @endif
        <tr>
            <td class="label">Tanggal Pelaksanaan</td>
            <td class="colon">:</td>
            <td>
                {{ $pengajuan->tanggal_mulai_kegiatan ? $pengajuan->tanggal_mulai_kegiatan->translatedFormat('d F Y') : '-' }}
                @if($pengajuan->tanggal_selesai_kegiatan && $pengajuan->tanggal_selesai_kegiatan->ne($pengajuan->tanggal_mulai_kegiatan))
                    s.d. {{ $pengajuan->tanggal_selesai_kegiatan->translatedFormat('d F Y') }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Lokasi Kegiatan</td>
            <td class="colon">:</td>
            <td>{{ $lokasi['nama_lokasi'] ?? '-' }} ({{ ($lokasi['dalam_area_kampus'] ?? 'ya') === 'ya' ? 'Dalam Area Kampus' : 'Luar Area Kampus' }})</td>
        </tr>
        <tr>
            <td class="label">Klasifikasi Risiko Satgas</td>
            <td class="colon">:</td>
            <td><strong>{{ $assessment->kategori_akhir ?? '-' }}</strong> (Skor Matriks: {{ $assessment->skor_total ?? 0 }} poin)</td>
        </tr>
    </table>

    <div class="clauses">
        <strong style="font-size: 9.5pt;">Dengan ini kami menyatakan dan berjanji untuk mematuhi sepenuhnya ketentuan berikut:</strong>
        <ol>
            <li>Menjamin seluruh rangkaian kegiatan <strong>bebas dari segala bentuk kekerasan fisik, kekerasan psikis, perundungan (bullying), perpeloncoan, intimidasi, kekerasan seksual, maupun diskriminasi</strong> sesuai Permendikbudristek PPKPT dan regulasi Institut Teknologi Garut.</li>
            <li>Melaksanakan kegiatan secara tertib tanpa konsumsi/peredaran minuman beralkohol, narkotika, psikotropika, zat adiktif, rokok elektrik/konvensional di area terlarang, serta senjata tajam atau benda berbahaya lainnya.</li>
            <li>Mematuhi batas waktu operasional, standar kelayakan fasilitas, kapasitas peserta, ketentuan pendamping/dosen/BKHM, serta protokol keselamatan dan tanggap darurat sesuai rekomendasi Satgas PPKPT.</li>
            <li>Menjaga kerahasiaan, martabat, dan keselamatan seluruh peserta serta segera melaporkan setiap potensi gangguan keamanan atau insiden kepada Satgas PPKPT ITG dan pimpinan terkait.</li>
            <li>Menyampaikan informasi lokasi, peserta, relasi kuasa, transportasi, dan penginapan secara jujur tanpa manipulasi substansi setelah pengajuan dikirimkan.</li>
            <li>Bersedia menerima sanksi pembekuan izin, penghentian kegiatan seketika, maupun sanksi organisasi dan akademik apabila terbukti melanggar pakta integritas ini.</li>
        </ol>
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-role">Pihak I: Ketua Organisasi / Penanggung Jawab</div>
                @if(!empty($org['disetujui']))
                    <div class="sig-badge">&#10003; DISETUJUI SECARA DIGITAL</div>
                @else
                    <div class="sig-badge-pending">MENUNGGU PERSETUJUAN</div>
                @endif
                <div class="sig-name">{{ $org['nama'] ?? ($pengajuan->user?->nama_ketua ?? $pengajuan->user?->name) }}</div>
                <div class="sig-meta">NIM/ID: {{ $org['nim'] ?? ($pengajuan->user?->nim_ketua ?? '-') }}</div>
                <div class="sig-meta">Waktu TTD Digital: {{ !empty($org['waktu']) ? \Carbon\Carbon::parse($org['waktu'])->translatedFormat('d M Y H:i') . ' WIB' : '-' }}</div>
            </td>
            <td>
                <div class="sig-role">Pihak II: Ketua Pelaksana Kegiatan</div>
                @if(!empty($pelaksana['disetujui']))
                    <div class="sig-badge">&#10003; DISETUJUI SECARA DIGITAL</div>
                @else
                    <div class="sig-badge-pending">MENUNGGU PERSETUJUAN</div>
                @endif
                <div class="sig-name">{{ $pelaksana['nama'] ?? ($identitas['ketua_pelaksana'] ?? '-') }}</div>
                <div class="sig-meta">NIM/Kontak: {{ $pelaksana['nim'] ?? ($identitas['nim_ketua_pelaksana'] ?? '-') }} / {{ $identitas['kontak'] ?? '-' }}</div>
                <div class="sig-meta">Waktu TTD Digital: {{ !empty($pelaksana['waktu']) ? \Carbon\Carbon::parse($pelaksana['waktu'])->translatedFormat('d M Y H:i') . ' WIB' : '-' }}</div>
            </td>
        </tr>
    </table>

    <div class="verify-box">
        <table class="verify-table">
            <tr>
                <td style="width: 72px; text-align: center;">
                    @if(!empty($qrCodeDataUri))
                        <img src="{{ $qrCodeDataUri }}" alt="QR Validasi Pakta Digital" style="width: 62px; height: 62px;" />
                    @endif
                </td>
                <td style="padding-left: 8px;">
                    <strong>Otomatisasi Dokumen Digital SKIN ITG</strong><br>
                    Dokumen Pakta Integritas PPKPT ini diterbitkan otomatis secara elektronik (tanpa perlu cetak/scan basah apabila disetujui digital oleh Ketua Organisasi &amp; Ketua Pelaksana).<br>
                    Kode Integritas Substansi: <code>{{ substr((string) ($assessment->hash_substansi ?? sha1((string) $pengajuan->id)), 0, 20) }}</code> &bull; Versi Pernyataan: {{ $org['versi_pernyataan'] ?? '1.0' }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
