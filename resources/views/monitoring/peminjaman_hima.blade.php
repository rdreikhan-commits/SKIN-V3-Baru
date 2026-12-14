<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Monitoring Peminjaman Sarpras &amp; Alat HIMA</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Rekap peminjaman ruangan/sarpras dan peralatan oleh HIMA pada lingkup <strong>{{ $scopeTitle }}</strong>.
                </p>
            </div>
            <div class="flex items-center gap-2">
                @hasrole('prodi')
                    <a href="{{ route('peminjaman.verifikasi.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0B1528] hover:bg-[#1E3A8A] text-white text-xs font-bold rounded-xl shadow-xs transition">
                        <span>Proses Antrean Peminjaman</span>
                        <span>&rarr;</span>
                    </a>
                @endhasrole
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    &larr; Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Context Banner --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-6 text-white shadow-md border border-indigo-900/40">
                <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-sky-500/20 blur-2xl"></div>
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="text-[11px] uppercase tracking-wider font-bold text-sky-300">Alur Peminjaman HIMA: HIMA &rarr; Prodi &rarr; Sarpras</div>
                        <div class="text-lg font-extrabold text-white">{{ $scopeTitle }}</div>
                        <p class="text-xs text-indigo-100/80 max-w-2xl">
                            Seluruh permohonan peminjaman ruangan dan peralatan milik HIMA disaring terlebih dahulu oleh Kaprodi sebelum dilanjutkan ke tim Sarpras.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="px-3.5 py-2 rounded-xl bg-white/10 border border-white/15 text-center">
                            <div class="text-[10px] uppercase text-indigo-200 font-semibold">Ruangan</div>
                            <div class="text-lg font-black text-white">{{ $peminjamanTempat->total() }}</div>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-white/10 border border-white/15 text-center">
                            <div class="text-[10px] uppercase text-indigo-200 font-semibold">Alat/Barang</div>
                            <div class="text-lg font-black text-white">{{ $peminjamanBarang->total() }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ruangan / Tempat --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs p-6 space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path></svg>
                    </span>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Peminjaman Ruangan / Sarana Prasarana</h3>
                        <p class="text-xs text-slate-500">Daftar penggunaan aula, ruang kelas, atau fasilitas kampus oleh HIMA.</p>
                    </div>
                </div>

                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>HIMA</x-table.th>
                            <x-table.th>Kegiatan</x-table.th>
                            <x-table.th>Ruangan</x-table.th>
                            <x-table.th>Waktu</x-table.th>
                            <x-table.th align="center">Status</x-table.th>
                            <x-table.th align="center">Surat</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($peminjamanTempat as $p)
                            <x-table.tr>
                                <x-table.td><span class="font-bold text-slate-900">{{ $p->user->name ?? '-' }}</span></x-table.td>
                                <x-table.td class="font-medium text-slate-800">{{ $p->nama_kegiatan }}</x-table.td>
                                <x-table.td class="text-slate-700">{{ $p->ruangan->nama_ruangan ?? '-' }}</x-table.td>
                                <x-table.td class="text-xs font-mono text-slate-700">{{ \Carbon\Carbon::parse($p->tgl_mulai)->format('d/m/Y') }} ({{ \Carbon\Carbon::parse($p->jam_mulai)->format('H:i') }}-{{ \Carbon\Carbon::parse($p->jam_selesai)->format('H:i') }})</x-table.td>
                                <x-table.td align="center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">{{ $p->status_akhir }}</span>
                                </x-table.td>
                                <x-table.td align="center">
                                    @if(str_contains(strtolower($p->status_akhir), 'selesai') || str_contains(strtolower($p->status_akhir), 'disetujui'))
                                        <a href="{{ route('peminjaman.tempat.cetak', $p) }}" target="_blank" class="px-3 py-1.5 text-xs font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-xl border border-emerald-200 transition">Cetak Izin</a>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada peminjaman ruangan HIMA." />
                        @endforelse
                    </tbody>
                </x-table>
                <div class="mt-3">{{ $peminjamanTempat->links() }}</div>
            </div>

            {{-- Peralatan / Barang --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs p-6 space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    </span>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Peminjaman Alat &amp; Perlengkapan</h3>
                        <p class="text-xs text-slate-500">Daftar logistik dan peralatan inventaris yang dipinjam oleh HIMA.</p>
                    </div>
                </div>

                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>HIMA</x-table.th>
                            <x-table.th>Kegiatan</x-table.th>
                            <x-table.th>Daftar Barang</x-table.th>
                            <x-table.th>Tanggal</x-table.th>
                            <x-table.th align="center">Status</x-table.th>
                            <x-table.th align="center">Bukti</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($peminjamanBarang as $p)
                            <x-table.tr>
                                <x-table.td><span class="font-bold text-slate-900">{{ $p->user->name ?? '-' }}</span></x-table.td>
                                <x-table.td class="font-medium text-slate-800">{{ $p->nama_kegiatan }}</x-table.td>
                                <x-table.td class="text-xs text-slate-700">
                                    @foreach($p->kebutuhan_barang ?? [] as $b)
                                        <div>&bull; {{ $b['nama_barang'] ?? '-' }} ({{ $b['qty'] ?? 1 }})</div>
                                    @endforeach
                                </x-table.td>
                                <x-table.td class="text-xs font-mono text-slate-700">{{ \Carbon\Carbon::parse($p->tgl_mulai)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($p->tgl_selesai)->format('d/m/Y') }}</x-table.td>
                                <x-table.td align="center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">{{ $p->status_akhir }}</span>
                                </x-table.td>
                                <x-table.td align="center">
                                    @if(str_contains(strtolower($p->status_akhir), 'digunakan') || str_contains(strtolower($p->status_akhir), 'kembali') || str_contains(strtolower($p->status_akhir), 'disetujui'))
                                        <a href="{{ route('peminjaman.barang.cetak', $p) }}" target="_blank" class="px-3 py-1.5 text-xs font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-xl border border-emerald-200 transition">Cetak Bukti</a>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada peminjaman alat/barang HIMA." />
                        @endforelse
                    </tbody>
                </x-table>
                <div class="mt-3">{{ $peminjamanBarang->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
