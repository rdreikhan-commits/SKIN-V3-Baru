<div class="bg-white border border-slate-200/80 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.02)] p-6 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </span>
            <div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">Agenda Kegiatan Mendatang (Semua Organisasi)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Jadwal kegiatan mendatang dari seluruh HIMA, UKM, BEM, dan BPM untuk koordinasi kampus.</p>
            </div>
        </div>
        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold self-start sm:self-auto">
            {{ $agendaMendatang->count() }} Agenda Terdekat
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
        @forelse($agendaMendatang as $ag)
            @php
                $kat = $ag->kategori_risiko ?? 'R1';
                $meta = $ag->satgasRiskAssessment?->kategori_meta ?? \App\Data\SatgasMatrixConfig::labelKategori($kat);
                $orgType = $ag->user?->isHima() ? 'HIMA' : ($ag->user?->hasRole('bem') ? 'BEM' : ($ag->user?->hasRole('bpm') ? 'BPM' : 'UKM'));
            @endphp
            <div class="p-3.5 rounded-xl border border-slate-200/80 hover:border-indigo-200 bg-slate-50/40 flex items-center justify-between gap-3 transition">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-100 flex flex-col items-center justify-center shrink-0 text-indigo-700">
                        <span class="text-xs font-black leading-none">{{ $ag->tanggal_mulai_kegiatan->format('d') }}</span>
                        <span class="text-[10px] font-bold uppercase mt-0.5">{{ $ag->tanggal_mulai_kegiatan->format('M') }}</span>
                    </div>
                    <div class="min-w-0 space-y-0.5">
                        <div class="font-bold text-slate-900 truncate">{{ $ag->nama_kegiatan }}</div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="font-semibold text-slate-700">{{ $ag->user->name ?? '-' }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-200/70 text-slate-700 font-bold text-[10px]">{{ $orgType }}</span>
                            <span class="px-1.5 py-0.5 rounded font-bold text-[10px] border {{ $meta['badge_class'] }}">{{ $kat }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 truncate">
                            {{ $ag->satgasRiskAssessment?->lokasi_json['nama_lokasi'] ?? 'Kampus ITG' }} &bull; {{ $ag->state->label ?? '-' }}
                        </div>
                    </div>
                </div>
                <a href="{{ route('pengajuan.surat-izin-pdf', $ag) }}" target="_blank"
                   class="shrink-0 px-2.5 py-1.5 rounded-lg bg-white hover:bg-indigo-50 text-indigo-700 border border-slate-200 hover:border-indigo-200 font-bold text-[11px] transition">
                    PDF
                </a>
            </div>
        @empty
            <div class="md:col-span-2 py-8 text-center text-slate-500">
                Belum ada agenda kegiatan mendatang dari organisasi mahasiswa saat ini.
            </div>
        @endforelse
    </div>
</div>
