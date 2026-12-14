<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Monitoring Surat Peringatan (SP)</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Pemantauan pembinaan &amp; surat peringatan resmi terkait HIMA atau mahasiswa di <strong>{{ $scopeTitle }}</strong>.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                    {{ $suratPeringatans->total() }} Catatan SP
                </span>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    &larr; Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-6 text-white shadow-md border border-indigo-900/40">
                <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-rose-500/20 blur-2xl"></div>
                <div class="relative z-10 space-y-1">
                    <div class="text-[11px] uppercase tracking-wider font-bold text-rose-300">Pembinaan Disiplin &amp; Tata Kelola Organisasi</div>
                    <div class="text-lg font-extrabold text-white">{{ $scopeTitle }}</div>
                    <p class="text-xs text-indigo-100/80 max-w-2xl">
                        Pantau catatan surat peringatan resmi (SP1–SP3) yang diterbitkan terkait keterlambatan LPJ atau pelanggaran ketertiban organisasi HIMA binaan.
                    </p>
                </div>
            </div>

            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs p-6">
                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Nomor &amp; Tanggal</x-table.th>
                            <x-table.th>Sasaran</x-table.th>
                            <x-table.th>Tingkat &amp; Perihal</x-table.th>
                            <x-table.th>Penerbit</x-table.th>
                            <x-table.th align="center">Status</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($suratPeringatans as $sp)
                            <x-table.tr>
                                <x-table.td class="text-xs">
                                    <div class="font-mono font-bold text-slate-900">{{ $sp->nomor_surat }}</div>
                                    <div class="text-slate-500">{{ $sp->tanggal_surat?->format('d/m/Y') ?? '-' }}</div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="font-semibold text-slate-900">{{ $sp->nama_penerima }}</div>
                                    <div class="text-xs text-slate-500">{{ $sp->identitas_penerima }}</div>
                                </x-table.td>
                                <x-table.td>
                                    <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200">{{ $sp->tingkat }}</span>
                                    <span class="font-medium text-slate-800 ml-1">{{ $sp->perihal }}</span>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $sp->alasan_singkat }}</div>
                                </x-table.td>
                                <x-table.td class="text-xs text-slate-700">{{ $sp->penerbit_label }}</x-table.td>
                                <x-table.td align="center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ strtoupper(str_replace('_', ' ', $sp->status)) }}
                                    </span>
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="5" message="Tidak ada catatan Surat Peringatan untuk lingkup Prodi/Fakultas ini." />
                        @endforelse
                    </tbody>
                </x-table>
                <div class="mt-4">{{ $suratPeringatans->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
