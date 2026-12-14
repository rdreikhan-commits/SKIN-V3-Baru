<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Monitoring Kegiatan &amp; Izin HIMA</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Pelacakan seluruh pengajuan kegiatan HIMA pada lingkup <strong>{{ $scopeTitle }}</strong>.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-800 text-xs font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                    {{ $pengajuans->total() }} Kegiatan Tercatat
                </span>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    &larr; Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            {{-- Context Banner --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-6 text-white shadow-md border border-indigo-900/40">
                <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-indigo-500/20 blur-2xl"></div>
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="text-[11px] uppercase tracking-wider font-bold text-indigo-300">Tracking &amp; Pengawasan Kegiatan</div>
                        <div class="text-lg font-extrabold text-white">{{ $scopeTitle }}</div>
                        <p class="text-xs text-indigo-100/80 max-w-2xl">
                            Pantau alur persetujuan proposal, klasifikasi tingkat risiko Satgas PPKPT (R1–R5), hingga unduh Surat Izin Resmi kegiatan HIMA.
                        </p>
                    </div>
                    <a href="{{ route('verifikasi.index') }}" class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-slate-900 hover:bg-indigo-50 text-xs font-extrabold shadow-xs transition">
                        <span>Buka Antrean Verifikasi</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('monitoring.kegiatan-hima') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ !request('fase') ? 'bg-[#0B1528] text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Semua</a>
                    <a href="{{ route('monitoring.kegiatan-hima', ['fase' => 'proses']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ request('fase') === 'proses' ? 'bg-amber-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Sedang Diproses</a>
                    <a href="{{ route('monitoring.kegiatan-hima', ['fase' => 'selesai']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ request('fase') === 'selesai' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Disahkan / Selesai</a>
                    <a href="{{ route('monitoring.kegiatan-hima', ['fase' => 'tolak']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ request('fase') === 'tolak' ? 'bg-rose-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Ditolak / Batal</a>
                </div>
                <form method="GET" class="flex items-center gap-2">
                    @if(request('fase'))
                        <input type="hidden" name="fase" value="{{ request('fase') }}">
                    @endif
                    <select name="risiko" onchange="this.form.submit()" class="text-xs font-semibold border-slate-300 rounded-xl py-2 px-3 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Semua Tingkat Risiko</option>
                        @foreach(['R1', 'R2', 'R3', 'R4', 'R5'] as $kat)
                            <option value="{{ $kat }}" {{ request('risiko') === $kat ? 'selected' : '' }}>Risiko {{ $kat }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            {{-- Table --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs p-6">
                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>HIMA / Prodi</x-table.th>
                            <x-table.th>Nama Kegiatan</x-table.th>
                            <x-table.th>Jadwal Pelaksanaan</x-table.th>
                            <x-table.th align="center">Klasifikasi Risiko</x-table.th>
                            <x-table.th align="center">Tahap Saat Ini</x-table.th>
                            <x-table.th align="center">Aksi &amp; Dokumen</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($pengajuans as $p)
                            @php $badge = $p->jenis_pengajuan_badge; @endphp
                            <x-table.tr>
                                <x-table.td>
                                    <div class="font-bold text-slate-900">{{ $p->user->name ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $p->user?->effectiveProdi() ?? '-' }}</div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="font-semibold text-slate-900">{{ $p->nama_kegiatan }}</div>
                                    @if($p->programKerja)
                                        <div class="text-[11px] text-indigo-700 mt-0.5">Proker: {{ $p->programKerja->nama_proker }}</div>
                                    @endif
                                </x-table.td>
                                <x-table.td class="text-xs font-mono text-slate-700">
                                    {{ $p->tanggal_mulai_kegiatan ? $p->tanggal_mulai_kegiatan->format('d/m/Y') : ($p->tanggal_pengajuan ? \Carbon\Carbon::parse($p->tanggal_pengajuan)->format('d/m/Y') : '-') }}
                                    @if($p->tanggal_selesai_kegiatan && $p->tanggal_selesai_kegiatan != $p->tanggal_mulai_kegiatan)
                                        - {{ $p->tanggal_selesai_kegiatan->format('d/m/Y') }}
                                    @endif
                                </x-table.td>
                                <x-table.td align="center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badge['class'] }}">
                                        <span>{{ $badge['icon'] }}</span>
                                        <span>{{ $badge['short_label'] }}</span>
                                    </span>
                                </x-table.td>
                                <x-table.td align="center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">
                                        {{ $p->state->label ?? '-' }}
                                    </span>
                                </x-table.td>
                                <x-table.td align="center">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('verifikasi.show', $p) }}" class="px-3 py-1.5 text-xs font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-xl border border-indigo-200 transition">
                                            Detail
                                        </a>
                                        <a href="{{ route('pengajuan.surat-izin-pdf', $p) }}" target="_blank" class="px-3 py-1.5 text-xs font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-xl border border-emerald-200 transition">
                                            PDF Izin
                                        </a>
                                    </div>
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada kegiatan HIMA yang diajukan pada lingkup ini." />
                        @endforelse
                    </tbody>
                </x-table>
                <div class="mt-4">{{ $pengajuans->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
