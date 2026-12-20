@php
    $assessment = $pengajuan->satgasRiskAssessment;
    $meta = $assessment ? $assessment->kategori_meta : null;
    $kontrol = $assessment?->kontrol_status ?? [];
    $docFiles = $assessment?->dokumen_files ?? [];
@endphp

@if($assessment)
@php
    $jalurSatgasLabel = match ($assessment->kategori_akhir) {
        'R1' => 'Jalur Reguler (Tanpa Antrean Satgas)',
        'R2' => 'Hanya Notifikasi Satgas (Tidak Menahan Jalur)',
        'R3' => 'Wajib Telaah & Rekomendasi Satgas',
        'R4' => 'Wajib Telaah Mendalam & Berita Acara R4',
        'R5' => 'Diblokir Sistem (Unsur Terlarang)',
        default => $meta['tindakan'] ?? '-',
    };
@endphp
<div class="sm:col-span-2 p-4 rounded-xl border-2 border-indigo-200 bg-indigo-50/40 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-200 pb-3">
        <div>
            <span class="text-xs font-extrabold text-indigo-950 uppercase tracking-wider flex items-center gap-1.5">
                🛡️ Identifikasi Risiko &amp; Rekomendasi Satgas PPKPT ({{ $assessment->versi_matriks }})
            </span>
            <p class="text-[11px] text-slate-600 mt-0.5">{{ $jalurSatgasLabel }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold border {{ $meta['badge_class'] }}">
                {{ $meta['nama'] }} (Skor: {{ $assessment->skor_total }})
            </span>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-white border border-slate-300 text-slate-800">
                Status: {{ strtoupper(str_replace('_', ' ', $assessment->status_kelayakan)) }}
            </span>
        </div>
    </div>

    {{-- Skor 9 Kelompok --}}
    <div class="grid grid-cols-3 sm:grid-cols-9 gap-1.5 text-center text-[11px]">
        @foreach(($assessment->skor_kelompok ?? []) as $grp => $val)
            <div class="p-1.5 rounded-lg bg-white border border-slate-200">
                <div class="font-bold text-slate-500">{{ $grp }}</div>
                <div class="font-extrabold text-slate-900 text-sm">{{ $val }}</div>
            </div>
        @endforeach
    </div>

    @if(!empty($assessment->alasan_tahan) || $assessment->isBlocked())
        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1">
            @if($assessment->isBlocked())
                <div class="font-bold">⛔ Diblokir (R5 Terlarang): Unsur kekerasan/larangan terdeteksi.</div>
            @endif
            @foreach(($assessment->alasan_tahan ?? []) as $alasan)
                <div>• {{ $alasan }}</div>
            @endforeach
        </div>
    @endif

    {{-- Aturan BR Terpicu & Kontrol --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
        <div class="p-3 bg-white rounded-lg border border-slate-200 space-y-1">
            <div class="font-bold text-slate-800">Kontrol Pendamping &amp; Pelindungan</div>
            <div>Total Peserta Unik: <strong>{{ $kontrol['total_peserta'] ?? 0 }}</strong> orang</div>
            <div>Pendamping Sah Institusi: <strong>{{ $kontrol['pendamping_aktual'] ?? 0 }}</strong> / Min <strong>{{ $kontrol['pendamping_min'] ?? 0 }}</strong>
                @if(($kontrol['pendamping_memadai'] ?? true) === false)
                    <span class="text-rose-700 font-bold">(Kurang)</span>
                @endif
            </div>
            @if(!empty($kontrol['butuh_pendamping_struktural_dan_bem_bpm']))
                <div class="text-amber-800 font-semibold">• Wajib 1 Struktural ITG + 1 Mahasiswa BEM/BPM (Luar Kampus / Akhir Pekan)</div>
            @endif
            @if($assessment->butuh_izin_orang_tua)
                <div class="text-rose-700 font-semibold">• Wajib Surat Izin Orang Tua / Wali</div>
            @endif
        </div>

        <div class="p-3 bg-white rounded-lg border border-slate-200 space-y-1">
            <div class="font-bold text-slate-800">Pemicu Aturan Sistem (BR)</div>
            @forelse(($assessment->pemicu_br ?? []) as $br)
                <div class="text-[11px] text-slate-700"><strong>{{ $br['kode'] }}</strong>: {{ $br['kondisi'] }} ({{ $br['ketentuan'] }})</div>
            @empty
                <div class="text-[11px] text-slate-400 italic">Tidak ada pemicu khusus.</div>
            @endforelse
        </div>
    </div>

    {{-- Dokumen & Lampiran --}}
    <div class="p-3 bg-white rounded-lg border border-slate-200 space-y-2 text-xs">
        <div class="font-bold text-slate-800">Berkas Lampiran Kontrol &amp; Surat Izin Standar</div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pengajuan.surat-izin-pdf', $pengajuan) }}" target="_blank"
               class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                📄 Unduh Surat Izin Standar (PDF)
            </a>
            @foreach(['file_pakta_ppks' => 'Pakta PPKPT', 'file_izin_orang_tua' => 'Izin Orang Tua', 'file_sop_kegiatan' => 'SOP Kegiatan', 'file_tanggap_darurat' => 'Tanggap Darurat'] as $fKey => $fLabel)
                @if(!empty($docFiles[$fKey]) || ($fKey === 'file_pakta_ppks' && !empty($pengajuan->file_pakta_ppks)))
                    <a href="{{ route('dokumen.risiko', ['pengajuan' => $pengajuan, 'jenis' => $fKey]) }}" target="_blank"
                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold hover:bg-emerald-100">
                        📎 {{ $fLabel }}
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Hasil Rekomendasi Tertulis Satgas PPKPT --}}
    @if($assessment->satgas_ditelaah_at)
        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-xs space-y-1">
            <div class="font-bold text-emerald-900">
                Hasil Rekomendasi Satgas PPKPT: {{ strtoupper(str_replace('_', ' ', $assessment->satgas_hasil ?? '-')) }}
                ({{ $assessment->satgas_nomor_rekomendasi ?? '-' }})
            </div>
            @if($assessment->satgas_catatan_syarat)
                <div><strong>Catatan / Syarat Mitigasi:</strong> {{ $assessment->satgas_catatan_syarat }}</div>
            @endif
            @if($assessment->satgas_berita_acara)
                <div><strong>Berita Acara Telaah Mendalam (R4):</strong> {{ $assessment->satgas_berita_acara }}</div>
            @endif
            <div class="text-[11px] text-emerald-800">
                Ditelaah oleh {{ $assessment->penelaah?->name ?? 'Satgas PPKPT' }} pada {{ $assessment->satgas_ditelaah_at->format('d/m/Y H:i') }} WIB
            </div>
        </div>
    @endif
</div>
@endif
