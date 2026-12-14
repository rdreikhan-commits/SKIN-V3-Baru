<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Transparansi Dana: {{ $user->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $user->effectiveProdi() ?? '-' }} ({{ $user->effectiveFakultas() ?? '-' }}) &bull; Laporan pagu, pencairan dana kegiatan, bukti transfer, dan mutasi kas.
                </p>
            </div>
            <a href="{{ route('monitoring.dana') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold shadow-2xs transition">
                &larr; Kembali ke Transparansi Dana
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- HIMA Profile Banner --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-6 text-white shadow-md border border-indigo-900/40">
                <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-emerald-500/20 blur-2xl"></div>
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        @if($user->hasCustomAvatar())
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-2xl object-cover border-2 border-white/20 shrink-0">
                        @else
                            <div class="w-14 h-14 rounded-2xl bg-indigo-500/30 border border-indigo-300/30 text-white font-black text-lg flex items-center justify-center shrink-0">
                                {{ $user->effectiveKodeProdi() ?? strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                        @endif
                        <div>
                            <div class="text-[11px] uppercase tracking-wider font-bold text-emerald-300">Detail Keuangan HIMA</div>
                            <div class="text-xl font-extrabold text-white">{{ $user->name }}</div>
                            <div class="text-xs text-indigo-100/80 mt-0.5">
                                {{ $user->effectiveProdi() ?? '-' }} &bull; Ketua: {{ $user->nama_ketua ?? 'Belum diisi' }}
                            </div>
                        </div>
                    </div>
                    @if($user->file_sk)
                        <a href="{{ route('dokumen.sk-ormawa', $user) }}" target="_blank" class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition">
                            Lihat SK Kepengurusan &rarr;
                        </a>
                    @endif
                </div>
            </div>

            {{-- 4 KPI Kartu Dana HIMA --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/90">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pagu Anggaran Awal</span>
                    <div class="text-2xl font-black text-slate-900 mt-2 font-mono">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Alokasi anggaran HIMA</div>
                </div>

                <div class="bg-gradient-to-br from-white to-amber-50/40 p-5 rounded-2xl shadow-xs border border-amber-200/80">
                    <span class="text-xs font-bold text-amber-800 uppercase tracking-wider">Dana Terpakai / Cair</span>
                    <div class="text-2xl font-black text-amber-700 mt-2 font-mono">Rp {{ number_format($terpakai, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-amber-700 font-medium mt-1">Total pencairan: Rp {{ number_format($totalCair, 0, ',', '.') }}</div>
                </div>

                <div class="bg-gradient-to-br from-white to-emerald-50/40 p-5 rounded-2xl shadow-xs border border-emerald-200/80">
                    <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Sisa Saldo Tersedia</span>
                    <div class="text-2xl font-black text-emerald-700 mt-2 font-mono">Rp {{ number_format($saldoSisa, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-emerald-700 font-medium mt-1">Saldo aktif HIMA</div>
                </div>

                <div class="bg-gradient-to-br from-white to-indigo-50/40 p-5 rounded-2xl shadow-xs border border-indigo-200/80">
                    <span class="text-xs font-bold text-indigo-800 uppercase tracking-wider">Persentase Serapan</span>
                    <div class="text-2xl font-black text-indigo-700 mt-2 font-mono">{{ $persen }}%</div>
                    <div class="mt-2.5 w-full bg-indigo-100 rounded-full h-2 overflow-hidden">
                        <div class="h-2 rounded-full {{ $persen > 85 ? 'bg-rose-500' : ($persen > 50 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                             style="width: {{ min(100, $persen) }}%;"></div>
                    </div>
                </div>
            </div>

            {{-- Daftar Pengajuan & Pencairan Dana --}}
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/90 p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Riwayat Pengajuan &amp; Pencairan Dana Kegiatan</h3>
                        <p class="text-xs text-slate-500">Daftar seluruh pengajuan dana beserta status, realisasi pencairan, dan bukti transfer.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold">{{ $pengajuans->total() }} Pengajuan</span>
                </div>

                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Kegiatan &amp; Proker</x-table.th>
                            <x-table.th>Tgl Pengajuan</x-table.th>
                            <x-table.th align="right">Dana Diajukan</x-table.th>
                            <x-table.th align="right">Dana Dicairkan</x-table.th>
                            <x-table.th align="center">Status</x-table.th>
                            <x-table.th align="center">Bukti / Detail</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($pengajuans as $p)
                            <x-table.tr>
                                <x-table.td>
                                    <div class="font-bold text-slate-900">{{ $p->nama_kegiatan }}</div>
                                    <div class="text-slate-500">{{ $p->programKerja?->nama_proker ?? '-' }}</div>
                                </x-table.td>
                                <x-table.td class="font-mono text-slate-700">{{ $p->tanggal_pengajuan ? \Carbon\Carbon::parse($p->tanggal_pengajuan)->format('d/m/Y') : '-' }}</x-table.td>
                                <x-table.td align="right" class="font-mono font-semibold text-slate-800">Rp {{ number_format((float) $p->dana_diajukan, 0, ',', '.') }}</x-table.td>
                                <x-table.td align="right" class="font-mono font-bold text-emerald-700">
                                    {{ $p->dana ? 'Rp ' . number_format((float) $p->dana->nominal_cair, 0, ',', '.') : '-' }}
                                </x-table.td>
                                <x-table.td align="center">
                                    <span class="px-2.5 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-800 border border-slate-200">{{ $p->state->label ?? '-' }}</span>
                                </x-table.td>
                                <x-table.td align="center">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($p->dana?->bukti_transfer)
                                            <a href="{{ route('dokumen.bukti-transfer', $p->dana) }}" target="_blank" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl font-bold transition">Bukti Transfer</a>
                                        @endif
                                        <a href="{{ route('verifikasi.show', $p) }}" class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl font-bold transition">Detail</a>
                                    </div>
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada pengajuan kegiatan/dana dari HIMA ini." />
                        @endforelse
                    </tbody>
                </x-table>
                <div>{{ $pengajuans->links() }}</div>
            </div>

            {{-- Histori Mutasi Saldo HIMA Ini --}}
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/90 p-6 space-y-3">
                <div class="pb-2 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Histori Mutasi Saldo Kas ({{ $user->name }})</h3>
                    <p class="text-xs text-slate-500">Catatan lengkap perubahan kas keluar/masuk organisasi ini.</p>
                </div>
                <x-table>
                    <x-table.thead>
                        <tr>
                            <x-table.th>Waktu</x-table.th>
                            <x-table.th>Keterangan</x-table.th>
                            <x-table.th align="right">Saldo Sebelum</x-table.th>
                            <x-table.th align="right">Perubahan</x-table.th>
                            <x-table.th align="right">Saldo Sesudah</x-table.th>
                            <x-table.th>Aktor</x-table.th>
                        </tr>
                    </x-table.thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($saldoHistori as $log)
                            @php $selisih = (float) $log->saldo_sesudah - (float) $log->saldo_sebelum; @endphp
                            <x-table.tr>
                                <x-table.td class="text-slate-500 font-mono">{{ $log->created_at?->format('d/m/Y H:i') }}</x-table.td>
                                <x-table.td class="text-slate-700">{{ $log->keterangan ?? ($log->jenis ?? '-') }}</x-table.td>
                                <x-table.td align="right" class="font-mono text-slate-600">Rp {{ number_format((float) $log->saldo_sebelum, 0, ',', '.') }}</x-table.td>
                                <x-table.td align="right" class="font-mono font-bold {{ $selisih >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $selisih >= 0 ? '+' : '' }}Rp {{ number_format($selisih, 0, ',', '.') }}
                                </x-table.td>
                                <x-table.td align="right" class="font-mono font-semibold text-slate-900">Rp {{ number_format((float) $log->saldo_sesudah, 0, ',', '.') }}</x-table.td>
                                <x-table.td class="text-slate-600">{{ $log->actor->name ?? 'Sistem' }}</x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty colspan="6" message="Belum ada mutasi saldo tercatat." />
                        @endforelse
                    </tbody>
                </x-table>
            </div>

        </div>
    </div>
</x-app-layout>
