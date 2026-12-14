<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Transparansi Dana Himpunan Mahasiswa (HIMA)</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Rekapitulasi pagu anggaran, realisasi pencairan dana, sisa saldo kas, dan histori mutasi dana HIMA pada lingkup <strong>{{ $scopeTitle }}</strong>.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                    {{ $himaList->count() }} HIMA Binaan
                </span>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    &larr; Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Context Banner --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-6 text-white shadow-md border border-indigo-900/40">
                <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-emerald-500/20 blur-2xl"></div>
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="text-[11px] uppercase tracking-wider font-bold text-emerald-300">Audit &amp; Transparansi Keuangan Organisasi</div>
                        <div class="text-lg font-extrabold text-white">{{ $scopeTitle }}</div>
                        <p class="text-xs text-indigo-100/80 max-w-2xl">
                            Keterbukaan penuh pagu anggaran, dana terserap, sisa saldo kas aktif, dan bukti transfer pencairan setiap himpunan binaan.
                        </p>
                    </div>
                    <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/15 shrink-0">
                        <div class="text-[10px] uppercase tracking-wider text-emerald-200 font-semibold">Total Sisa Saldo Aktif</div>
                        <div class="text-xl font-black font-mono text-white">Rp {{ number_format($totalSisaAll, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>

            {{-- 4 Kartu KPI Konsolidasi Dana HIMA --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/90">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pagu HIMA</span>
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-slate-900 mt-2 font-mono">Rp {{ number_format($totalPaguAll, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Alokasi anggaran awal lingkup ini</div>
                </div>

                <div class="bg-gradient-to-br from-white to-amber-50/40 p-5 rounded-2xl shadow-xs border border-amber-200/80">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-800 uppercase tracking-wider">Dana Terpakai / Diserap</span>
                        <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-amber-700 mt-2 font-mono">Rp {{ number_format($totalTerpakaiAll, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-amber-700 font-medium mt-1">Dicairkan resmi: Rp {{ number_format($totalCairAll, 0, ',', '.') }}</div>
                </div>

                <div class="bg-gradient-to-br from-white to-emerald-50/40 p-5 rounded-2xl shadow-xs border border-emerald-200/80">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Total Sisa Saldo HIMA</span>
                        <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-emerald-700 mt-2 font-mono">Rp {{ number_format($totalSisaAll, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-emerald-700 font-medium mt-1">Saldo kas aktif saat ini</div>
                </div>

                <div class="bg-gradient-to-br from-white to-indigo-50/40 p-5 rounded-2xl shadow-xs border border-indigo-200/80">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-indigo-800 uppercase tracking-wider">Persentase Serapan</span>
                        <span class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path></svg>
                        </span>
                    </div>
                    <div class="text-2xl font-black text-indigo-700 mt-2 font-mono">{{ $persenSerapanAll }}%</div>
                    <div class="mt-2.5 w-full bg-indigo-100 rounded-full h-2 overflow-hidden">
                        <div class="h-2 rounded-full bg-indigo-600" style="width: {{ min(100, $persenSerapanAll) }}%;"></div>
                    </div>
                </div>
            </div>

            {{-- Tabel Rincian Dana per HIMA --}}
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/90 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Rincian Pagu &amp; Realisasi per Himpunan</h3>
                        <p class="text-xs text-slate-500">Klik Detail untuk melihat seluruh transaksi pencairan, proposal, bukti transfer, dan mutasi saldo tiap HIMA.</p>
                    </div>
                    <form method="GET" action="{{ route('monitoring.dana') }}" class="flex items-center gap-2">
                        <input type="text" name="q" value="{{ $search }}" placeholder="Cari HIMA / Prodi / Ketua..."
                               class="text-xs border-slate-300 rounded-xl px-3.5 py-2 w-56 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500">
                        <button type="submit" class="px-4 py-2 bg-[#0B1528] hover:bg-[#1E3A8A] text-white text-xs font-bold rounded-xl transition">Cari</button>
                    </form>
                </div>

                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>HIMA &amp; Program Studi</x-table.th>
                            <x-table.th align="right">Pagu Awal</x-table.th>
                            <x-table.th align="right">Dana Terpakai</x-table.th>
                            <x-table.th align="right">Sisa Saldo</x-table.th>
                            <x-table.th align="center">Serapan</x-table.th>
                            <x-table.th align="center">Aksi</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($himaList as $row)
                            <x-table.tr>
                                <x-table.td>
                                    <div class="font-bold text-slate-900">{{ $row['user']->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $row['prodi'] }} &bull; Ketua: {{ $row['user']->nama_ketua ?: '-' }}</div>
                                </x-table.td>
                                <x-table.td align="right" class="font-mono font-semibold text-slate-800">
                                    Rp {{ number_format($row['saldo_awal'], 0, ',', '.') }}
                                </x-table.td>
                                <x-table.td align="right" class="font-mono font-semibold text-amber-700">
                                    Rp {{ number_format($row['terpakai'], 0, ',', '.') }}
                                </x-table.td>
                                <x-table.td align="right" class="font-mono font-bold text-emerald-700">
                                    Rp {{ number_format($row['saldo'], 0, ',', '.') }}
                                </x-table.td>
                                <x-table.td align="center">
                                    <div class="text-xs font-bold text-slate-700 mb-1">{{ $row['persen'] }}%</div>
                                    <div class="w-24 mx-auto bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-1.5 rounded-full {{ $row['persen'] > 85 ? 'bg-rose-500' : ($row['persen'] > 50 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                             style="width: {{ min(100, $row['persen']) }}%;"></div>
                                    </div>
                                </x-table.td>
                                <x-table.td align="center">
                                    <a href="{{ route('monitoring.dana.show', $row['user']) }}"
                                       class="inline-flex items-center px-3.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-xs font-bold transition">
                                        Detail &rarr;
                                    </a>
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada data HIMA pada lingkup ini." />
                        @endforelse
                    </tbody>
                </x-table>
            </div>

            {{-- Riwayat Mutasi Saldo Terbaru --}}
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/90 p-6 space-y-3">
                <div class="pb-2 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Riwayat Mutasi Saldo Kas HIMA Terbaru</h3>
                    <p class="text-xs text-slate-500">Log perubahan pagu, penambahan anggaran, dan pencairan kas pada HIMA binaan.</p>
                </div>
                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Waktu</x-table.th>
                            <x-table.th>HIMA</x-table.th>
                            <x-table.th>Keterangan</x-table.th>
                            <x-table.th align="right">Perubahan</x-table.th>
                            <x-table.th align="right">Saldo Akhir</x-table.th>
                            <x-table.th>Aktor</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($saldoHistori as $log)
                            @php $selisih = (float) $log->saldo_sesudah - (float) $log->saldo_sebelum; @endphp
                            <x-table.tr>
                                <x-table.td class="text-slate-500 whitespace-nowrap font-mono">{{ $log->created_at?->format('d/m/Y H:i') }}</x-table.td>
                                <x-table.td class="font-bold text-slate-900">{{ $log->user->name ?? '-' }}</x-table.td>
                                <x-table.td class="text-slate-700">{{ $log->keterangan ?? ($log->jenis ?? '-') }}</x-table.td>
                                <x-table.td align="right" class="font-mono font-bold {{ $selisih >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $selisih >= 0 ? '+' : '' }}Rp {{ number_format($selisih, 0, ',', '.') }}
                                </x-table.td>
                                <x-table.td align="right" class="font-mono font-semibold text-slate-800">
                                    Rp {{ number_format((float) $log->saldo_sesudah, 0, ',', '.') }}
                                </x-table.td>
                                <x-table.td class="text-slate-600">{{ $log->actor->name ?? 'Sistem' }}</x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada riwayat mutasi saldo untuk HIMA di lingkup ini." />
                        @endforelse
                    </tbody>
                </x-table>
            </div>
        </div>
    </div>
</x-app-layout>
