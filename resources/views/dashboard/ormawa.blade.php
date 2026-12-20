<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ Auth::user()->isHima() ? __('Dashboard Himpunan (HIMA) — Pengajuan Dana Non-Akademik & LPJ') : __('Dashboard Ormawa') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            @if(isset($menungguLpj) && $menungguLpj->isNotEmpty())
            <div class="mb-6 p-4 rounded-lg bg-amber-50 border-l-4 border-amber-500 shadow-sm">
                <div class="flex items-start justify-between flex-col sm:flex-row gap-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0 text-amber-600 mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-bold text-amber-900">Perhatian: Anda memiliki {{ $menungguLpj->count() }} kegiatan yang menunggu unggah LPJ</h4>
                            <p class="text-xs text-amber-800 mt-1">
                                Dana kegiatan telah dicairkan oleh Bendahara. Segera unggah Laporan Pertanggungjawaban (LPJ) setelah kegiatan selesai agar akses pengajuan proposal baru dapat dibuka kembali.
                            </p>
                            <div class="mt-2 space-y-1">
                                @foreach($menungguLpj as $item)
                                <div class="text-xs font-semibold text-gray-800 flex items-center gap-2">
                                    <span>• {{ $item->nama_kegiatan }} (Rp {{ number_format($item->dana_diajukan, 0, ',', '.') }})</span>
                                    <a href="{{ route('lpj.create', $item) }}" class="text-indigo-700 underline font-bold hover:text-indigo-900">Unggah LPJ Sekarang &rarr;</a>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            @if(isset($spAktif) && $spAktif->isNotEmpty())
            <div class="mb-6 p-4 rounded-xl bg-red-50 border-l-4 border-red-600 shadow-sm">
                <div class="flex items-start justify-between flex-col sm:flex-row gap-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0 text-red-600 mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-bold text-red-950 flex items-center gap-2">
                                <span>Perhatian: Organisasi Anda Menerima {{ $spAktif->count() }} Surat Peringatan (SP) Resmi</span>
                            </h4>
                            <p class="text-xs text-red-800 mt-1">
                                Pimpinan institusi kampus telah menerbitkan surat peringatan resmi terkait kedisiplinan organisasi Anda. Harap perhatikan sanksi dan lakukan tindak lanjut segera.
                            </p>
                            <div class="mt-3 space-y-2">
                                @foreach($spAktif->take(3) as $sp)
                                <div class="bg-white/80 rounded-lg p-2.5 border border-red-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px]
                                            @if($sp->tingkat === 'SP-3') bg-red-600 text-white
                                            @elseif($sp->tingkat === 'SP-2') bg-orange-500 text-white
                                            @else bg-amber-400 text-gray-900
                                            @endif">
                                            {{ $sp->tingkat }}
                                        </span>
                                        <span class="font-bold text-gray-900">{{ $sp->nomor_surat }}</span>
                                        <span class="text-gray-600 hidden md:inline">— {{ Str::limit($sp->perihal, 50) }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-gray-500 text-[11px]">{{ $sp->tanggal_surat ? $sp->tanggal_surat->format('d/m/Y') : '' }}</span>
                                        <a href="{{ route('sp.saya.show', $sp) }}" class="inline-flex items-center gap-1 text-red-700 font-bold hover:text-red-900 underline text-xs">
                                            <span>Lihat Dokumen</span> &rarr;
                                        </a>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="mt-2.5">
                                <a href="{{ route('sp.saya.index') }}" class="text-xs font-semibold text-red-700 hover:text-red-900 underline">
                                    Buka Halaman Surat Peringatan Saya &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Top Stats Cards (Opsi A: Modern Academic Executive) -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
                <!-- Sisa Saldo Tersedia -->
                <div class="col-span-2 sm:col-span-1 group bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_16px_rgba(0,0,0,0.03)] hover:shadow-md hover:border-emerald-300 transition-all duration-200 p-4 flex flex-col justify-between min-h-[136px]">
                    <div class="flex items-center justify-between gap-1.5 mb-2">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">
                            {{ Auth::user()->isHima() ? 'Dana Non-Akademik' : 'Kas Ormawa' }}
                        </span>
                    </div>
                    <div class="my-auto py-1">
                        <div class="text-2xl font-extrabold font-mono text-emerald-600 tracking-tight leading-none">
                            Rp {{ number_format($stats['saldo'], 0, ',', '.') }}
                        </div>
                        <div class="text-xs font-bold text-slate-900 mt-1 line-clamp-1">{{ Auth::user()->isHima() ? 'Sisa Saldo Tersedia' : 'Sisa Saldo Tersedia' }}</div>
                    </div>
                    <a href="{{ route('pengajuan.index') }}" class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-blue-600 group-hover:text-blue-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
                        <span>Cek Mutasi</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                <!-- Total Dana Diberikan -->
                <div class="group bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_16px_rgba(0,0,0,0.03)] hover:shadow-md hover:border-blue-300 transition-all duration-200 p-4 flex flex-col justify-between min-h-[136px]">
                    <div class="flex items-center justify-between gap-1.5 mb-2">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">
                            {{ Auth::user()->isHima() ? 'Pagu Non-Akademik' : 'Pagu Anggaran' }}
                        </span>
                    </div>
                    <div class="my-auto py-1">
                        <div class="text-2xl font-extrabold font-mono text-[#1E40AF] tracking-tight leading-none">
                            Rp {{ number_format($stats['total_dana'], 0, ',', '.') }}
                        </div>
                        <div class="text-xs font-bold text-slate-900 mt-1 line-clamp-1">{{ Auth::user()->isHima() ? 'Total Dana Dicairkan' : 'Total Dana Diberikan' }}</div>
                    </div>
                    <a href="{{ route('pengajuan.index') }}" class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-blue-600 group-hover:text-blue-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
                        <span>Rincian Pagu</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                <!-- Dana Terpakai & Diproses -->
                <div class="group bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_16px_rgba(0,0,0,0.03)] hover:shadow-md hover:border-amber-300 transition-all duration-200 p-4 flex flex-col justify-between min-h-[136px]">
                    <div class="flex items-center justify-between gap-1.5 mb-2">
                        <div class="w-8 h-8 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">
                            Realisasi
                        </span>
                    </div>
                    <div class="my-auto py-1">
                        <div class="text-2xl font-extrabold font-mono text-amber-600 tracking-tight leading-none">
                            Rp {{ number_format($stats['dana_diproses'], 0, ',', '.') }}
                        </div>
                        <div class="text-xs font-bold text-slate-900 mt-1 line-clamp-1">Dana Terpakai & Diproses</div>
                    </div>
                    <a href="{{ route('pengajuan.index') }}" class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-blue-600 group-hover:text-blue-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
                        <span>Tracking Dana</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                <!-- Total Proposal Diajukan -->
                <div class="group bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_16px_rgba(0,0,0,0.03)] hover:shadow-md hover:border-indigo-300 transition-all duration-200 p-4 flex flex-col justify-between min-h-[136px]">
                    <div class="flex items-center justify-between gap-1.5 mb-2">
                        <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">
                            Total Usulan
                        </span>
                    </div>
                    <div class="my-auto py-1">
                        <div class="text-2xl font-extrabold font-mono text-indigo-600 tracking-tight leading-none">
                            {{ $stats['total_pengajuan'] }}
                        </div>
                        <div class="text-xs font-bold text-slate-900 mt-1 line-clamp-1">{{ Auth::user()->isHima() ? 'Total Pengajuan Dana' : 'Total Proposal Diajukan' }}</div>
                    </div>
                    <a href="{{ route('pengajuan.index') }}" class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-blue-600 group-hover:text-blue-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
                        <span>Lihat Semua</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                <!-- Proposal Dalam Proses -->
                <div class="group bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_16px_rgba(0,0,0,0.03)] hover:shadow-md hover:border-purple-300 transition-all duration-200 p-4 flex flex-col justify-between min-h-[136px]">
                    <div class="flex items-center justify-between gap-1.5 mb-2">
                        <div class="w-8 h-8 rounded-xl bg-purple-50 border border-purple-100 flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition-transform">
                            <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <span class="px-2 py-0.5 rounded-full @if($stats['sedang_proses'] > 0) bg-purple-100 text-purple-700 @else bg-slate-100 text-slate-600 @endif font-bold text-[10px]">
                            Review Aktif
                        </span>
                    </div>
                    <div class="my-auto py-1">
                        <div class="text-2xl font-extrabold font-mono text-purple-600 tracking-tight leading-none">
                            {{ $stats['sedang_proses'] }}
                        </div>
                        <div class="text-xs font-bold text-slate-900 mt-1 line-clamp-1">{{ Auth::user()->isHima() ? 'Pengajuan Sedang Diproses' : 'Proposal Dalam Proses' }}</div>
                    </div>
                    <a href="{{ route('pengajuan.index') }}" class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold text-blue-600 group-hover:text-blue-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
                        <span>Pantau Progres</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>
            </div>

            @php
                $totalPagu = ($stats['saldo'] ?? 0) + ($stats['dana_diproses'] ?? 0) + ($stats['total_dana'] ?? 0);
                $pctSaldo = $totalPagu > 0 ? round((($stats['saldo'] ?? 0) / $totalPagu) * 100) : 100;
                $pctDiproses = $totalPagu > 0 ? round((($stats['dana_diproses'] ?? 0) / $totalPagu) * 100) : 0;
                $pctTerpakai = $totalPagu > 0 ? round((($stats['total_dana'] ?? 0) / $totalPagu) * 100) : 0;
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Visualisasi Dana (Executive Split Layout) -->
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_20px_rgba(0,0,0,0.02)] p-6 flex flex-col justify-between overflow-hidden">
                    <div>
                        <!-- Header -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ Auth::user()->isHima() ? 'Visualisasi Alokasi Dana Non-Akademik' : 'Visualisasi Alokasi & Realisasi Anggaran' }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5">{{ Auth::user()->isHima() ? 'Monitoring realisasi dana kegiatan non-akademik Himpunan Mahasiswa (HIMA) T.A. 2026/2027' : 'Monitoring serapan pagu kas ormawa aktif Tahun Akademik 2026/2027' }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 shrink-0">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Anggaran Sehat {{ $pctSaldo }}%
                            </span>
                        </div>

                        <!-- Body: Donut + Progress Breakdown -->
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center py-6">
                            <!-- Donut Column -->
                            <div class="md:col-span-5 flex flex-col items-center justify-center">
                                <div class="relative w-40 h-40 flex items-center justify-center">
                                    <canvas id="financeChart" class="w-full h-full"></canvas>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
                                        <span class="text-2xl font-extrabold font-mono text-emerald-600 leading-none">{{ $pctSaldo }}%</span>
                                        <span class="text-[11px] font-semibold text-slate-500 mt-1">Saldo Utuh</span>
                                    </div>
                                </div>
                                <!-- Legend below donut -->
                                <div class="flex flex-wrap items-center justify-center gap-3 mt-4 text-[11px] text-slate-600 font-medium">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Sisa Saldo
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Diproses
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Terpakai
                                    </span>
                                </div>
                            </div>

                            <!-- Progress Breakdown Column -->
                            <div class="md:col-span-7 space-y-4">
                                <!-- Bar 1: Sisa Saldo -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold text-slate-700">Sisa Saldo Tersedia</span>
                                        <div class="font-mono font-bold text-slate-900">
                                            Rp {{ number_format($stats['saldo'], 0, ',', '.') }}
                                            <span class="text-emerald-600 font-bold ml-1">({{ $pctSaldo }}%)</span>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                        <div class="bg-emerald-500 h-2.5 rounded-full transition-all duration-500" style="width: {{ $pctSaldo }}%"></div>
                                    </div>
                                </div>

                                <!-- Bar 2: Dana Diproses -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold text-slate-700">Dana Sedang Diproses (Antrean)</span>
                                        <div class="font-mono font-bold text-slate-900">
                                            Rp {{ number_format($stats['dana_diproses'], 0, ',', '.') }}
                                            <span class="text-amber-600 font-bold ml-1">({{ $pctDiproses }}%)</span>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                        <div class="bg-amber-500 h-2.5 rounded-full transition-all duration-500" style="width: {{ $pctDiproses }}%"></div>
                                    </div>
                                </div>

                                <!-- Bar 3: Dana Terpakai -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold text-slate-700">Dana Terealisasi & Selesai</span>
                                        <div class="font-mono font-bold text-slate-900">
                                            Rp {{ number_format($stats['total_dana'], 0, ',', '.') }}
                                            <span class="text-rose-600 font-bold ml-1">({{ $pctTerpakai }}%)</span>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                        <div class="bg-rose-500 h-2.5 rounded-full transition-all duration-500" style="width: {{ $pctTerpakai }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Tip & CTA -->
                    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2 text-slate-600 min-w-0">
                            <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                            <span class="leading-normal">{{ Auth::user()->isHima() ? 'Ajukan proposal dana non-akademik minimal H-14 kegiatan agar verifikasi tepat waktu.' : 'Ajukan proposal minimal H-14 kegiatan agar verifikasi tepat waktu.' }}</span>
                        </div>
                        <a href="{{ route('pengajuan.create') }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 min-h-[44px] bg-[#0B1528] hover:bg-[#1E3A8A] text-white rounded-xl font-bold shadow-xs hover:shadow transition-all shrink-0 whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                            <span>{{ Auth::user()->isHima() ? '+ Ajukan Dana Non-Akademik' : '+ Buat Pengajuan Baru' }}</span>
                        </a>
                    </div>
                </div>

                <!-- Informasi Akun (Executive Ormawa Identity) -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_4px_20px_rgba(0,0,0,0.02)] overflow-hidden flex flex-col justify-between">
                    <div>
                        <!-- Header Banner -->
                        <div class="bg-[#0B1528] text-white px-5 py-3.5 flex items-center justify-between">
                            <span class="text-[11px] font-bold text-blue-300 uppercase tracking-wider">{{ Auth::user()->isHima() ? 'Portal Himpunan Mahasiswa' : 'Portal Resmi Ormawa' }}</span>
                            <span class="text-[11px] font-medium text-slate-300">T.A. 2026/2027</span>
                        </div>

                        <!-- Profile Info Body -->
                        <div class="p-5">
                            <div class="flex items-center space-x-3.5 mb-4">
                                <div class="relative">
                                    <img src="{{ Auth::user()->avatar_url }}" 
                                         alt="Logo {{ Auth::user()->name }}"
                                         class="w-14 h-14 rounded-2xl object-cover bg-white p-0.5 ring-2 ring-slate-100 shadow-xs">
                                    <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white" title="Akun Terverifikasi"></span>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-slate-900 text-sm truncate">{{ Auth::user()->name }}</h4>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ '@' . Auth::user()->username }} • ID: ORM-{{ str_pad(Auth::user()->id, 3, '0', STR_PAD_LEFT) }}</p>
                                </div>
                            </div>

                            <!-- Badges -->
                            <div class="flex flex-wrap gap-2 mb-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ Auth::user()->status_akun ?? 'Aktif' }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                    <svg class="w-3 h-3 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    <span>{{ Auth::user()->isHima() ? 'Himpunan Mahasiswa (HIMA)' : 'Ormawa Kampus' }}</span>
                                </span>
                            </div>

                            <!-- Structural Metadata -->
                            <div class="bg-slate-50/80 border border-slate-100 rounded-xl p-3 space-y-2 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Pembina Institusi:</span>
                                    <span class="font-bold text-slate-800">BKHM ITG</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Pengawas Legislatif:</span>
                                    <span class="font-bold text-slate-800">BPM ITG</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Status Legalitas:</span>
                                    <span class="font-semibold text-emerald-700">SK Rektor Terdaftar</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Link -->
                    <div class="px-5 py-3.5 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                        <a href="{{ route('profile.edit') }}" class="text-xs font-bold text-blue-700 hover:text-blue-900 transition flex items-center gap-1 group">
                            <span>Pengaturan Profil & SK Organisasi</span>
                            <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            @if(Auth::user()->isHima())
                <!-- Khusus HIMA: Informasi Fitur Aktif HIMA & Panduan -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                    <div class="lg:col-span-2 bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200/80 p-6">
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Portal Fitur Himpunan Mahasiswa (HIMA)</h3>
                                <p class="text-xs text-slate-500">Fitur organisasi Anda diselaraskan dengan UKM dan dikelola langsung melalui kebijakan BKHM.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @if(\App\Models\HimaFiturSetting::isAktif('pengajuan'))
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold flex items-center justify-center">1</span>
                                    <h4 class="text-xs font-bold text-slate-800">Pengajuan Dana &amp; Proposal</h4>
                                </div>
                                <p class="text-[11px] text-slate-600 mb-3">Ajukan anggaran kegiatan langsung ke BEM & kemahasiswaan kampus ITG.</p>
                                <a href="{{ route('pengajuan.create') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-800 underline">
                                    <span>Buat Pengajuan</span> &rarr;
                                </a>
                            </div>
                            @endif

                            @if(\App\Models\HimaFiturSetting::isAktif('lpj'))
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 text-xs font-bold flex items-center justify-center">2</span>
                                    <h4 class="text-xs font-bold text-slate-800">Laporan Pertanggungjawaban (LPJ)</h4>
                                </div>
                                <p class="text-[11px] text-slate-600 mb-3">
                                    {{ Auth::user()->isHima() ? 'Unggah LPJ resmi kegiatan HIMA untuk diverifikasi oleh Kaprodi dan Dekanat Fakultas.' : 'Unggah LPJ resmi kegiatan untuk diverifikasi hingga BKHM (pemberitahuan otomatis ke WR3).' }}
                                </p>
                                <a href="{{ route('generator.lpj.create') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-800 underline">
                                    <span>Buat / Unggah LPJ</span> &rarr;
                                </a>
                            </div>
                            @endif

                            @if(\App\Models\HimaFiturSetting::isAktif('sarpras'))
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 text-xs font-bold flex items-center justify-center">3</span>
                                    <h4 class="text-xs font-bold text-slate-800">Peminjaman Sarpras Kampus</h4>
                                </div>
                                <p class="text-[11px] text-slate-600 mb-3">Pinjam ruangan/fasilitas dan barang inventaris kampus secara digital.</p>
                                <a href="{{ route('peminjaman.tempat.create') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-800 underline">
                                    <span>Ajukan Peminjaman</span> &rarr;
                                </a>
                            </div>
                            @endif

                            @if(\App\Models\HimaFiturSetting::isAktif('persuratan'))
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="w-6 h-6 rounded-lg bg-cyan-100 text-cyan-800 text-xs font-bold flex items-center justify-center">4</span>
                                    <h4 class="text-xs font-bold text-slate-800">Persuratan Digital</h4>
                                </div>
                                <p class="text-[11px] text-slate-600 mb-3">Buat proposal otomatis, surat dinas ber-kop resmi, dan arsip digital.</p>
                                <a href="{{ route('generator.create') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-800 underline">
                                    <span>Buat Surat / Proposal</span> &rarr;
                                </a>
                            </div>
                            @endif

                            @if(\App\Models\HimaFiturSetting::isAktif('proker'))
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="w-6 h-6 rounded-lg bg-purple-100 text-purple-800 text-xs font-bold flex items-center justify-center">5</span>
                                    <h4 class="text-xs font-bold text-slate-800">Program Kerja Tahunan</h4>
                                </div>
                                <p class="text-[11px] text-slate-600 mb-3">Daftarkan dan pantau realisasi program kerja himpunan Anda.</p>
                                <a href="{{ route('proker.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-800 underline">
                                    <span>Kelola Program Kerja</span> &rarr;
                                </a>
                            </div>
                            @endif

                            @if(\App\Models\HimaFiturSetting::isAktif('prestasi'))
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-800 text-xs font-bold flex items-center justify-center">6</span>
                                    <h4 class="text-xs font-bold text-slate-800">Pelaporan Prestasi</h4>
                                </div>
                                <p class="text-[11px] text-slate-600 mb-3">Laporkan prestasi kompetisi mahasiswa prodi untuk validasi BKHM.</p>
                                <a href="{{ route('prestasi.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-800 underline">
                                    <span>Lapor Prestasi</span> &rarr;
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200/80 p-6">
                        <h3 class="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100">Pengumuman Terbaru</h3>
                        <div class="space-y-4">
                            @forelse($announcements ?? [] as $ann)
                                <div class="p-3 bg-indigo-50/60 rounded-xl border-l-4 border-indigo-500">
                                    <p class="text-sm font-bold text-slate-900">{{ $ann->judul }}</p>
                                    <p class="text-xs text-gray-600 line-clamp-2 mt-1">{{ $ann->isi }}</p>
                                </div>
                            @empty
                                <p class="text-gray-500 italic text-xs">Belum ada pengumuman.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif

            @if(!Auth::user()->isHima() || \App\Models\HimaFiturSetting::isAktif('sarpras'))
                <!-- Calendar / Facility Usage -->
                <div class="lg:col-span-3 bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-200 p-5 mb-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">Jadwal Terpadu Fasilitas &amp; Rapat</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Tampilan ringkas pemakaian fasilitas kampus dan agenda rapat</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-xs mt-2 sm:mt-0">
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 ring-2 ring-indigo-100"></span>
                                Fasilitas ({{ $facilities->count() }})
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 ring-2 ring-amber-100"></span>
                                Rapat ({{ $meetings->count() }})
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                        <div class="lg:col-span-7">
                            <x-calendar-style />
                            <div class="skin-calendar-wrapper skin-calendar-compact">
                                <div id="calendar"></div>
                            </div>
                        </div>
                        <div class="lg:col-span-5 bg-slate-50/70 border border-slate-200/80 rounded-xl p-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between border-b border-slate-200/70 pb-2">
                                <span class="font-bold text-slate-800">Jadwal Terdekat</span>
                                <span class="text-[11px] text-slate-500">{{ $facilities->count() + $meetings->count() }} Total</span>
                            </div>
                            <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                                @foreach($facilities->take(4) as $fac)
                                    <div class="p-2.5 rounded-lg bg-white border border-slate-200/80 flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-800 truncate">{{ $fac->ruangan->nama_ruangan ?? $fac->nama_kegiatan }}</div>
                                            <div class="text-[11px] text-slate-500 truncate">{{ $fac->nama_kegiatan }}</div>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-[10px] whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($fac->tgl_mulai)->format('d/m') }}
                                        </span>
                                    </div>
                                @endforeach
                                @foreach($meetings->take(4) as $m)
                                    <div class="p-2.5 rounded-lg bg-white border border-slate-200/80 flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-800 truncate">{{ $m->judul_rapat }}</div>
                                            <div class="text-[11px] text-slate-500">Agenda Rapat</div>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold text-[10px] whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($m->tanggal_rapat)->format('d/m') }}
                                        </span>
                                    </div>
                                @endforeach
                                @if($facilities->isEmpty() && $meetings->isEmpty())
                                    <div class="py-6 text-center text-slate-500">Belum ada jadwal fasilitas atau rapat aktif.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

                <!-- Agenda & Facilities List (Simplified) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-lg font-bold mb-4">Agenda Rapat Mendatang</h3>
                        <div class="space-y-4">
                            @forelse($meetings ?? [] as $meeting)
                                <div class="flex items-start space-x-3 p-2 hover:bg-gray-50 rounded transition">
                                    <div class="bg-indigo-100 text-indigo-600 p-2 rounded text-center min-w-[50px]">
                                        <div class="text-xs font-bold uppercase">{{ \Carbon\Carbon::parse($meeting->tanggal_rapat)->format('M') }}</div>
                                        <div class="text-lg font-bold">{{ \Carbon\Carbon::parse($meeting->tanggal_rapat)->format('d') }}</div>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold">{{ $meeting->judul_rapat }}</p>
                                        <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($meeting->tanggal_rapat)->format('d M Y') }} {{ $meeting->jam_rapat ?? '' }} WIB</p>
                                    </div>
                                </div>
                            @empty
                                <p class="text-gray-500 italic text-sm">Tidak ada jadwal rapat.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-lg font-bold mb-4">Pemakaian Fasilitas Terdekat</h3>
                        <div class="space-y-4">
                            @forelse($facilities ?? [] as $fac)
                                <div class="flex items-center justify-between p-2 border-b last:border-0">
                                    <div>
                                        <p class="text-sm font-bold">{{ $fac->ruangan->nama_ruangan ?? $fac->nama_kegiatan }}</p>
                                        <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($fac->tgl_mulai)->format('d M Y') }} - {{ \Carbon\Carbon::parse($fac->tgl_selesai)->format('d M Y') }}</p>
                                    </div>
                                    <span class="text-xs px-2 py-1 bg-green-100 text-green-700 rounded">{{ $fac->status_akhir ?? 'Aktif' }}</span>
                                </div>
                            @empty
                                <p class="text-gray-500 italic text-sm">Tidak ada jadwal pemakaian.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-lg font-bold mb-4">Pengumuman Terbaru</h3>
                        <div class="space-y-4">
                            @forelse($announcements ?? [] as $ann)
                                <div class="p-3 bg-indigo-50 rounded-lg border-l-4 border-indigo-500">
                                    <p class="text-sm font-bold">{{ $ann->judul }}</p>
                                    <p class="text-xs text-gray-600 line-clamp-2">{{ $ann->isi }}</p>
                                </div>
                            @empty
                                <p class="text-gray-500 italic text-sm">Belum ada pengumuman.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Finance Chart (Modern Academic Donut)
            const ctx = document.getElementById('financeChart').getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Sisa Saldo', 'Dana Diproses', 'Dana Terpakai'],
                    datasets: [{
                        data: [
                            {{ $stats['saldo'] }}, 
                            {{ $stats['dana_diproses'] }}, 
                            {{ $stats['total_dana'] }}
                        ],
                        backgroundColor: ['#10B981', '#F59E0B', '#EF4444'],
                        hoverBackgroundColor: ['#059669', '#D97706', '#DC2626'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const val = context.raw || 0;
                                    return ' ' + context.label + ': Rp ' + Number(val).toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });

            // FullCalendar Integration
            const calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                const calendar = new FullCalendar.Calendar(calendarEl, {
                    locale: 'id',
                    initialView: 'dayGridMonth',
                    height: 'auto',
                    contentHeight: 310,
                    fixedWeekCount: false,
                    dayMaxEvents: 2,
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: [
                        @foreach($facilities as $fac)
                            {
                                title: '{{ $fac->ruangan->nama_ruangan ?? $fac->nama_kegiatan }}',
                                start: '{{ $fac->tgl_mulai }}',
                                end: '{{ \Carbon\Carbon::parse($fac->tgl_selesai)->addDay()->format('Y-m-d') }}',
                                color: '#4f46e5'
                            },
                        @endforeach
                        @foreach($meetings as $m)
                            {
                                title: 'Rapat: {{ $m->judul_rapat }}',
                                start: '{{ $m->tanggal_rapat }}',
                                color: '#f59e0b'
                            },
                        @endforeach
                    ],
                    eventClick: function(info) {
                        alert('Peminjaman: ' + info.event.title);
                    }
                });
                calendar.render();
            }
        });
    </script>
</x-app-layout>
