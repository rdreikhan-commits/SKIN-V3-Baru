<div x-data="{ filterInfo: 'all' }" class="bg-white border border-slate-200/80 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.02)] p-6 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
        <div>
            <h3 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                Informasi Kegiatan HIMA &amp; Ormawa (Tembusan Tanpa Verifikasi)
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Daftar pengajuan HIMA yang disahkan Dekanat (langsung ke Bendahara/Selesai) serta kegiatan R1 &amp; R2 lintas ormawa sebagai informasi pimpinan.
            </p>
        </div>
        <div class="flex flex-wrap gap-1.5 text-xs shrink-0">
            <button type="button" @click="filterInfo = 'all'"
                    :class="filterInfo === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                Semua ({{ $kegiatanInformasi->count() }})
            </button>
            <button type="button" @click="filterInfo = 'hima'"
                    :class="filterInfo === 'hima' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-800 hover:bg-indigo-100'"
                    class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                Info HIMA
            </button>
            <button type="button" @click="filterInfo = 'R2'"
                    :class="filterInfo === 'R2' ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-800 hover:bg-sky-100'"
                    class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                Notifikasi R2
            </button>
            <button type="button" @click="filterInfo = 'R1'"
                    :class="filterInfo === 'R1' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                    class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer">
                Reguler R1
            </button>
        </div>
    </div>

    <x-table>
        <x-table.thead>
            <x-table.tr>
                <x-table.th>Organisasi</x-table.th>
                <x-table.th>Nama Kegiatan &amp; Lokasi</x-table.th>
                <x-table.th>Jadwal</x-table.th>
                <x-table.th align="center">Klasifikasi &amp; Jalur</x-table.th>
                <x-table.th align="center">Status Alur</x-table.th>
                <x-table.th align="center">Dokumen</x-table.th>
            </x-table.tr>
        </x-table.thead>
        <tbody class="divide-y divide-slate-100 bg-white text-xs">
            @forelse($kegiatanInformasi as $p)
                @php
                    $isHimaItem = $p->isHima();
                    $kat = $p->kategori_risiko ?? 'R1';
                    $meta = $p->satgasRiskAssessment?->kategori_meta ?? \App\Data\SatgasMatrixConfig::labelKategori($kat);
                @endphp
                <tr x-show="filterInfo === 'all' || (filterInfo === 'hima' && {{ $isHimaItem ? 'true' : 'false' }}) || filterInfo === '{{ $kat }}'"
                    class="hover:bg-slate-50/70 transition">
                    <x-table.td>
                        <div class="font-bold text-slate-900">{{ $p->user->name ?? '-' }}</div>
                        <div class="text-[11px] text-slate-500">
                            {{ $isHimaItem ? ('HIMA • ' . ($p->user?->effectiveProdi() ?? '-')) : 'UKM / Ormawa Institut' }}
                        </div>
                    </x-table.td>
                    <x-table.td>
                        <div class="font-semibold text-slate-900">{{ $p->nama_kegiatan }}</div>
                        <div class="text-[11px] text-slate-500">{{ $p->satgasRiskAssessment?->lokasi_json['nama_lokasi'] ?? 'Dalam Kampus ITG' }}</div>
                    </x-table.td>
                    <x-table.td class="font-mono text-slate-700 whitespace-nowrap">
                        {{ $p->tanggal_mulai_kegiatan ? $p->tanggal_mulai_kegiatan->format('d/m/Y') : ($p->tanggal_pengajuan ? \Carbon\Carbon::parse($p->tanggal_pengajuan)->format('d/m/Y') : '-') }}
                    </x-table.td>
                    <x-table.td align="center">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-bold border {{ $meta['badge_class'] }}">
                            {{ $meta['nama'] }}
                        </span>
                        <div class="text-[10px] text-slate-500 mt-0.5">
                            {{ $isHimaItem ? 'Info HIMA (Tanpa Verifikasi)' : ($kat === 'R2' ? 'Notifikasi R2' : 'Reguler R1') }}
                        </div>
                    </x-table.td>
                    <x-table.td align="center">
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-semibold whitespace-nowrap">
                            {{ $p->state->label ?? '-' }}
                        </span>
                    </x-table.td>
                    <x-table.td align="center" class="whitespace-nowrap">
                        <a href="{{ route('pengajuan.surat-izin-pdf', $p) }}" target="_blank"
                           class="inline-flex items-center px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold transition">
                            PDF Izin &rarr;
                        </a>
                    </x-table.td>
                </tr>
            @empty
                <x-table.empty colspan="6" message="Belum ada informasi kegiatan HIMA maupun R1/R2 saat ini." />
            @endforelse
        </tbody>
    </x-table>
</div>
