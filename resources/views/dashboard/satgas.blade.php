<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">
                    Dashboard Satgas PPKPT ITG
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Antrean telaah risiko tinggi (R3/R4) dan pemantauan informasi kegiatan R1 &amp; R2.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('verifikasi.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0B1528] hover:bg-[#1E3A8A] text-white text-xs font-bold shadow-xs transition min-h-[40px]">
                    <span>Antrean Telaah R3/R4</span>
                    <span class="px-2 py-0.5 rounded-full bg-white/15 text-[11px]">{{ $stats['antrian_verifikasi'] }}</span>
                </a>
                <a href="{{ route('satgas.sp.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition min-h-[40px]">
                    <span>Surat Peringatan</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- 4 KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <a href="{{ route('verifikasi.index') }}"
                   class="bg-white p-5 rounded-2xl border border-amber-200/90 shadow-xs hover:border-amber-400 transition">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-800">Wajib Telaah (R3 / R4)</div>
                    <div class="text-3xl font-black text-amber-700 mt-2">{{ $stats['antrian_verifikasi'] }}</div>
                    <div class="text-xs text-slate-500 mt-1">Menunggu rekomendasi tertulis Satgas &rarr;</div>
                </a>

                <div class="bg-white p-5 rounded-2xl border border-sky-200/90 shadow-xs">
                    <div class="text-xs font-bold uppercase tracking-wider text-sky-800">Info Notifikasi (R2 Sedang)</div>
                    <div class="text-3xl font-black text-sky-700 mt-2">{{ $stats['total_info_r2'] }}</div>
                    <div class="text-xs text-slate-500 mt-1">Otomatis lanjut reguler, tampil untuk pantauan</div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-emerald-200/90 shadow-xs">
                    <div class="text-xs font-bold uppercase tracking-wider text-emerald-800">Jalur Reguler (R1 Rendah)</div>
                    <div class="text-3xl font-black text-emerald-700 mt-2">{{ $stats['total_info_r1'] }}</div>
                    <div class="text-xs text-slate-500 mt-1">Kegiatan rutin kampus, tanpa antrean telaah</div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Selesai Ditelaah (Bulan Ini)</div>
                    <div class="text-3xl font-black text-slate-900 mt-2">{{ $stats['total_disetujui'] }}</div>
                    <div class="text-xs text-slate-500 mt-1">Rekomendasi diterbitkan bulan berjalan</div>
                </div>
            </div>

            {{-- Antrean Wajib Verifikasi Satgas (R3 / R4) --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Antrean Wajib Telaah &amp; Rekomendasi (R3 / R4)</h3>
                        <p class="text-xs text-slate-500">Kegiatan berisiko tinggi yang memerlukan persetujuan tertulis / Berita Acara dari Satgas PPKPT sebelum dilanjutkan.</p>
                    </div>
                    <a href="{{ route('verifikasi.index') }}" class="text-xs font-bold text-indigo-700 hover:underline shrink-0">Buka Daftar Verifikasi &rarr;</a>
                </div>

                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Organisasi</x-table.th>
                            <x-table.th>Kegiatan &amp; Lokasi</x-table.th>
                            <x-table.th>Jadwal</x-table.th>
                            <x-table.th align="center">Kategori Risiko</x-table.th>
                            <x-table.th align="center">Aksi</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($antrianTelaah as $p)
                            @php $meta = $p->satgasRiskAssessment?->kategori_meta; @endphp
                            <x-table.tr>
                                <x-table.td>
                                    <div class="font-bold text-slate-900">{{ $p->user->name ?? '-' }}</div>
                                    <div class="text-slate-500">{{ $p->user?->effectiveProdi() ?? ($p->user?->isHima() ? 'HIMA' : 'UKM/Ormawa') }}</div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="font-semibold text-slate-900">{{ $p->nama_kegiatan }}</div>
                                    <div class="text-slate-500">{{ $p->satgasRiskAssessment?->lokasi_json['nama_lokasi'] ?? ucwords(str_replace('_', ' ', $p->kategori_kegiatan ?? '-')) }}</div>
                                </x-table.td>
                                <x-table.td class="font-mono text-slate-700">
                                    {{ $p->tanggal_mulai_kegiatan ? $p->tanggal_mulai_kegiatan->format('d/m/Y') : '-' }}
                                </x-table.td>
                                <x-table.td align="center">
                                    @if($meta)
                                        <span class="px-2.5 py-0.5 rounded-full font-bold border {{ $meta['badge_class'] }}">
                                            {{ $meta['nama'] }} (Skor: {{ $p->satgasRiskAssessment->skor_total }})
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold">Perlu Telaah</span>
                                    @endif
                                </x-table.td>
                                <x-table.td align="center">
                                    <a href="{{ route('verifikasi.show', $p) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-xl bg-[#0B1528] hover:bg-[#1E3A8A] text-white font-bold transition">
                                        Telaah &rarr;
                                    </a>
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="5" message="Tidak ada kegiatan R3/R4 yang menunggu telaah Satgas PPKPT saat ini." />
                        @endforelse
                    </tbody>
                </x-table>
            </div>

            {{-- Daftar Informasi Kegiatan (R2 Notifikasi & R1 Reguler — Tanpa Antrean Verifikasi) --}}
            <div x-data="{ filterRisiko: 'all' }" class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Informasi Kegiatan Mahasiswa (R2 Notifikasi &amp; R1 Reguler)</h3>
                        <p class="text-xs text-slate-500">
                            Daftar kegiatan Ormawa kategori <strong>R1</strong> &amp; <strong>R2</strong> untuk pemantauan informasi saja (berjalan otomatis di jalur reguler tanpa verifikasi Satgas).
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-xs shrink-0">
                        <button type="button" @click="filterRisiko = 'all'"
                                :class="filterRisiko === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                            Semua ({{ $kegiatanInformasi->count() }})
                        </button>
                        <button type="button" @click="filterRisiko = 'R2'"
                                :class="filterRisiko === 'R2' ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-800 hover:bg-sky-100'"
                                class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                            Notifikasi R2
                        </button>
                        <button type="button" @click="filterRisiko = 'R1'"
                                :class="filterRisiko === 'R1' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                                class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                            Reguler R1
                        </button>
                    </div>
                </div>

                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Organisasi</x-table.th>
                            <x-table.th>Nama Kegiatan &amp; Lokasi</x-table.th>
                            <x-table.th>Jadwal Pelaksanaan</x-table.th>
                            <x-table.th align="center">Kategori &amp; Sifat Info</x-table.th>
                            <x-table.th align="center">Status Alur</x-table.th>
                            <x-table.th align="center">Dokumen</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($kegiatanInformasi as $p)
                            @php
                                $kat = $p->kategori_risiko ?? 'R1';
                                $meta = $p->satgasRiskAssessment?->kategori_meta ?? \App\Data\SatgasMatrixConfig::labelKategori($kat);
                            @endphp
                            <tr x-show="filterRisiko === 'all' || filterRisiko === '{{ $kat }}'" class="hover:bg-slate-50/70 transition">
                                <x-table.td>
                                    <div class="font-bold text-slate-900">{{ $p->user->name ?? '-' }}</div>
                                    <div class="text-slate-500">{{ $p->user?->effectiveProdi() ?? ($p->user?->isHima() ? 'HIMA' : 'UKM/Ormawa') }}</div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="font-semibold text-slate-900">{{ $p->nama_kegiatan }}</div>
                                    <div class="text-slate-500">{{ $p->satgasRiskAssessment?->lokasi_json['nama_lokasi'] ?? 'Dalam Kampus ITG' }}</div>
                                </x-table.td>
                                <x-table.td class="font-mono text-slate-700">
                                    {{ $p->tanggal_mulai_kegiatan ? $p->tanggal_mulai_kegiatan->format('d/m/Y') : '-' }}
                                </x-table.td>
                                <x-table.td align="center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-bold border {{ $meta['badge_class'] }}">
                                        {{ $meta['nama'] }} (Skor: {{ $p->skor_risiko ?? 0 }})
                                    </span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                        {{ $kat === 'R2' ? 'Informasi & Checklist Saja' : 'Jalur Reguler (Tanpa Telaah)' }}
                                    </div>
                                </x-table.td>
                                <x-table.td align="center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-semibold">
                                        {{ $p->state->label ?? '-' }}
                                    </span>
                                </x-table.td>
                                <x-table.td align="center">
                                    <a href="{{ route('pengajuan.surat-izin-pdf', $p) }}" target="_blank"
                                       class="inline-flex items-center px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold transition">
                                        Surat Izin &amp; Risiko (PDF)
                                    </a>
                                </x-table.td>
                            </tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada kegiatan R1 atau R2 yang diajukan." />
                        @endforelse
                    </tbody>
                </x-table>
            </div>

        </div>
    </div>
</x-app-layout>
