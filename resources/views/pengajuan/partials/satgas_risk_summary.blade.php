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

    $skorKelompok = $assessment->skor_kelompok ?? [];
    $aspekLabel = [
        'J' => 'Jenis',
        'T' => 'Waktu',
        'L' => 'Lokasi',
        'F' => 'Fisik',
        'PS' => 'Peserta',
        'RK' => 'Relasi Kuasa',
        'TR' => 'Transportasi',
        'IN' => 'Menginap',
        'E' => 'Mitra',
    ];
    $penyumbangSkor = collect($skorKelompok)->filter(fn ($v) => (int) $v > 0);
    $statusLolos = ($assessment->status_kelayakan ?? '') === 'lolos';
@endphp

<div x-data="{ showDetail: false }"
     class="sm:col-span-2 p-4 sm:p-5 rounded-2xl border border-indigo-200/90 bg-white shadow-2xs space-y-3.5">

    {{-- Header Ringkas --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b border-slate-100 pb-3">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-1.5">
                    🛡️ Identifikasi Risiko Satgas PPKPT
                </span>
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $assessment->versi_matriks }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">{{ $jalurSatgasLabel }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold border {{ $meta['badge_class'] }}">
                {{ $meta['nama'] }} (Skor: {{ $assessment->skor_total }})
            </span>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $statusLolos ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                {{ strtoupper(str_replace('_', ' ', $assessment->status_kelayakan)) }}
            </span>
        </div>
    </div>

    {{-- Peringatan Tahan / Blokir (Hanya muncul bila ada masalah) --}}
    @if(!empty($assessment->alasan_tahan) || $assessment->isBlocked())
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1">
            @if($assessment->isBlocked())
                <div class="font-bold">⛔ Diblokir (R5 Terlarang): Unsur kekerasan/larangan terdeteksi.</div>
            @endif
            @foreach(($assessment->alasan_tahan ?? []) as $alasan)
                <div>• {{ $alasan }}</div>
            @endforeach
        </div>
    @endif

    {{-- Ringkasan 3 Kolom Padat --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Aspek Pemicu Skor</div>
            @if($penyumbangSkor->isNotEmpty())
                <div class="flex flex-wrap gap-1.5 pt-0.5">
                    @foreach($penyumbangSkor as $grp => $val)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-800 font-bold text-[11px]">
                            {{ $aspekLabel[$grp] ?? $grp }} ({{ $grp }}): +{{ $val }}
                        </span>
                    @endforeach
                </div>
            @else
                <div class="text-emerald-700 font-semibold">Semua 9 aspek bernilai 0 (Aman)</div>
            @endif
        </div>

        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Kontrol Pendamping</div>
            <div class="text-slate-800 font-semibold">
                Peserta: {{ $kontrol['total_peserta'] ?? 0 }} org &bull; Pendamping: {{ $kontrol['pendamping_aktual'] ?? 0 }}/{{ $kontrol['pendamping_min'] ?? 0 }}
                @if(($kontrol['pendamping_memadai'] ?? true) === false)
                    <span class="text-rose-700 font-bold">(Kurang)</span>
                @endif
            </div>
            @if(!empty($kontrol['butuh_pendamping_struktural_dan_bem_bpm']))
                <div class="text-[11px] text-amber-800 font-medium">Wajib 1 Struktural + 1 BEM/BPM</div>
            @endif
            @if($assessment->butuh_izin_orang_tua)
                <div class="text-[11px] text-rose-700 font-medium">Wajib Izin Orang Tua / Wali</div>
            @endif
        </div>

        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Dokumen &amp; Surat Izin</div>
            <div class="flex flex-wrap gap-1.5">
                <a href="{{ route('pengajuan.surat-izin-pdf', $pengajuan) }}" target="_blank"
                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px] transition">
                    📄 Unduh Surat Izin Standar (PDF)
                </a>
                @if(!empty(($assessment->identitas_json ?? [])['pakta_digital_otomatis']) && !empty($assessment->pernyataan_ketua_org['disetujui']) && !empty($assessment->pernyataan_ketua_pelaksana['disetujui']))
                    <a href="{{ route('pengajuan.pakta-ppks-pdf', $pengajuan) }}" target="_blank"
                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] transition">
                        🛡️ Unduh Pakta Integritas Digital (PDF)
                    </a>
                @endif
                @foreach(['file_pakta_ppks' => 'Pakta PPKPT', 'file_izin_orang_tua' => 'Izin Orang Tua', 'file_sop_kegiatan' => 'SOP', 'file_tanggap_darurat' => 'Darurat'] as $fKey => $fLabel)
                    @if(!empty($docFiles[$fKey]) || ($fKey === 'file_pakta_ppks' && !empty($pengajuan->file_pakta_ppks)))
                        <a href="{{ route('dokumen.risiko', ['pengajuan' => $pengajuan, 'jenis' => $fKey]) }}" target="_blank"
                           class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-[11px] hover:bg-emerald-100 transition">
                            📎 {{ $fLabel }}
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- Hasil Rekomendasi Tertulis Satgas PPKPT (Jika sudah ditelaah) --}}
    @if($assessment->satgas_ditelaah_at)
        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-xs space-y-1">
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

    {{-- Tombol Lipat Rincian Teknis (9 Aspek & Kode Aturan BR) --}}
    <div class="pt-1 flex items-center justify-between border-t border-slate-100">
        <button type="button" @click="showDetail = !showDetail"
                class="text-[11px] font-bold text-indigo-700 hover:text-indigo-900 inline-flex items-center gap-1 cursor-pointer">
            <span x-text="showDetail ? '▲ Sembunyikan Rincian 9 Aspek &amp; Aturan BR' : '▼ Lihat Rincian 9 Aspek &amp; Aturan BR'"></span>
        </button>
        <span class="text-[11px] text-slate-400">
            {{ count($assessment->pemicu_br ?? []) }} aturan terpicu
        </span>
    </div>

    <div x-show="showDetail" x-cloak class="space-y-3 pt-1">
        {{-- 9 Kelompok Dalam 1 Baris Horizontal Rapi --}}
        <div style="display: flex; flex-wrap: wrap; gap: 6px;" class="text-center text-[11px]">
            @foreach($skorKelompok as $grp => $val)
                @php $isNonZero = (int) $val > 0; @endphp
                <div style="flex: 1 1 56px;"
                     class="px-2 py-1.5 rounded-lg border {{ $isNonZero ? 'bg-indigo-50 border-indigo-200 text-indigo-900' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                    <div class="font-bold text-[10px]">{{ $grp }}</div>
                    <div class="font-extrabold text-xs {{ $isNonZero ? 'text-indigo-700' : 'text-slate-700' }}">{{ $val }}</div>
                </div>
            @endforeach
        </div>

        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1 text-xs">
            <div class="font-bold text-slate-800">Pemicu Aturan Sistem (BR)</div>
            @forelse(($assessment->pemicu_br ?? []) as $br)
                <div class="text-[11px] text-slate-700"><strong>{{ $br['kode'] }}</strong>: {{ $br['kondisi'] }} ({{ $br['ketentuan'] }})</div>
            @empty
                <div class="text-[11px] text-slate-400 italic">Tidak ada pemicu khusus.</div>
            @endforelse
        </div>
    </div>
</div>
@endif
