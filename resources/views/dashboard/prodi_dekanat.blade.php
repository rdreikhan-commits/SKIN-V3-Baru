<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">
                    {{ $isProdi ? 'Dashboard Pembina HIMA (Kaprodi)' : 'Dashboard Dekanat Fakultas' }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">{{ $scopeTitle }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('verifikasi.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0B1528] hover:bg-[#1E3A8A] text-white text-xs font-bold shadow-xs transition min-h-[40px]">
                    <svg class="w-4 h-4 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Verifikasi Proposal</span>
                    <span class="px-2 py-0.5 rounded-full bg-white/15 text-[11px]">{{ $stats['antrian_verifikasi'] }}</span>
                </a>
                @if($isProdi)
                    <a href="{{ route('peminjaman.verifikasi.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition min-h-[40px]">
                        <svg class="w-4 h-4 text-indigo-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <span>Sarpras &amp; Alat</span>
                        <span class="px-2 py-0.5 rounded-full bg-white/20 text-[11px]">{{ $stats['antrian_sarpras'] }}</span>
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-50/70 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Hero Welcome Banner --}}
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-6 sm:p-8 text-white shadow-lg border border-indigo-900/40">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-indigo-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-500/10 blur-3xl"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/25 border border-indigo-300/30 text-indigo-100 font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                {{ $isProdi ? 'Pembina HIMA • Program Studi' : 'Pimpinan Fakultas • Dekanat' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-slate-200 font-medium">
                                <svg class="w-3.5 h-3.5 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                {{ now()->translatedFormat('l, d F Y') }}
                            </span>
                        </div>

                        <div>
                            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                Selamat datang, {{ auth()->user()->name }}
                            </h1>
                            <p class="text-xs sm:text-sm text-indigo-100/85 mt-1 leading-relaxed">
                                @if($isProdi)
                                    Pantau aktivitas {{ $himaBinaan->count() }} HIMA binaan, setujui program kerja &amp; proposal kegiatan, verifikasi peminjaman sarpras sebelum ke Sarpras, serta awasi serapan anggaran dan LPJ Prodi.
                                @else
                                    Pusat kendali pengawasan Dekanat untuk {{ $himaBinaan->count() }} HIMA lintas Program Studi: pengesahan kegiatan &amp; LPJ HIMA, transparansi serapan dana, arsip, serta capaian prestasi fakultas.
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                            <a href="{{ route('verifikasi.index') }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-slate-900 hover:bg-indigo-50 text-xs font-extrabold shadow-xs transition min-h-[42px]">
                                <span>Proses Proposal ({{ $stats['antrian_verifikasi'] }})</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <a href="{{ route('monitoring.dana') }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-300/30 text-emerald-100 text-xs font-bold transition min-h-[42px]">
                                <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>Transparansi Dana</span>
                            </a>
                            <a href="{{ route('proker.index') }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition min-h-[42px]">
                                <span>Program Kerja</span>
                                @if($stats['proker_menunggu'] > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black">{{ $stats['proker_menunggu'] }}</span>
                                @endif
                            </a>
                        </div>
                    </div>

                    {{-- Quick Summary Box Inside Hero --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 gap-3 shrink-0 lg:w-72">
                        <div class="rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 p-3.5">
                            <div class="text-[11px] uppercase tracking-wider text-indigo-200 font-semibold">LPJ Masuk</div>
                            <div class="text-2xl font-black text-white mt-1">{{ $stats['total_lpj'] }}</div>
                            <a href="{{ route('lpj.index') }}" class="text-[11px] text-indigo-200 hover:text-white font-semibold inline-flex items-center gap-1 mt-1">
                                Pantau LPJ &rarr;
                            </a>
                        </div>
                        <div class="rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 p-3.5">
                            <div class="text-[11px] uppercase tracking-wider text-indigo-200 font-semibold">Prestasi</div>
                            <div class="text-2xl font-black text-white mt-1">{{ $stats['total_prestasi'] }}</div>
                            <a href="{{ route('prestasi.index') }}" class="text-[11px] text-indigo-200 hover:text-white font-semibold inline-flex items-center gap-1 mt-1">
                                Rekap Prestasi &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4 Stat Cards Utama --}}
            @php
                $totalPagu = (float) ($stats['total_pagu_hima'] ?? 0);
                $totalTerpakai = (float) ($stats['total_terpakai_hima'] ?? 0);
                $persenSerapan = $totalPagu > 0 ? round(($totalTerpakai / $totalPagu) * 100, 1) : 0;
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <a href="{{ route('verifikasi.index') }}"
                   class="group bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-indigo-300 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Antrean Proposal</div>
                            <div class="text-3xl font-black text-slate-900 mt-2">{{ $stats['antrian_verifikasi'] }}</div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Disetujui bulan ini: <strong class="text-slate-800">{{ $stats['total_disetujui'] }}</strong></span>
                        <span class="text-indigo-600 font-bold group-hover:translate-x-0.5 transition">&rarr;</span>
                    </div>
                </a>

                @if($isProdi)
                    <a href="{{ route('peminjaman.verifikasi.index') }}"
                       class="group bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-sky-300 transition-all">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Antrean Sarpras &amp; Alat</div>
                                <div class="text-3xl font-black text-sky-700 mt-2">{{ $stats['antrian_sarpras'] }}</div>
                            </div>
                            <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center group-hover:bg-sky-600 group-hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Peminjaman HIMA ke Prodi</span>
                            <span class="text-sky-600 font-bold group-hover:translate-x-0.5 transition">&rarr;</span>
                        </div>
                    </a>
                @else
                    <a href="{{ route('monitoring.kegiatan-hima') }}"
                       class="group bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-sky-300 transition-all">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">HIMA Binaan Fakultas</div>
                                <div class="text-3xl font-black text-sky-700 mt-2">{{ $himaBinaan->count() }}</div>
                            </div>
                            <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center group-hover:bg-sky-600 group-hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Monitoring kegiatan lintas Prodi</span>
                            <span class="text-sky-600 font-bold group-hover:translate-x-0.5 transition">&rarr;</span>
                        </div>
                    </a>
                @endif

                <a href="{{ route('proker.index') }}"
                   class="group bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-300 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Program Kerja HIMA</div>
                            <div class="text-3xl font-black text-amber-600 mt-2">{{ $stats['total_proker'] }}</div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Menunggu ACC Prodi: <strong class="text-amber-700">{{ $stats['proker_menunggu'] }}</strong></span>
                        <span class="text-amber-600 font-bold group-hover:translate-x-0.5 transition">&rarr;</span>
                    </div>
                </a>

                <a href="{{ route('monitoring.dana') }}"
                   class="group bg-gradient-to-br from-white to-emerald-50/40 p-5 rounded-2xl border border-emerald-200/90 shadow-xs hover:shadow-md hover:border-emerald-400 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold uppercase tracking-wider text-emerald-800">Transparansi Dana HIMA</div>
                            <div class="text-xl font-black text-emerald-700 mt-2 font-mono truncate">
                                Rp {{ number_format($stats['total_sisa_hima'], 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-emerald-100/80 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-emerald-100 space-y-1.5">
                        <div class="w-full bg-emerald-100 rounded-full h-1.5 overflow-hidden">
                            <div class="h-1.5 rounded-full {{ $persenSerapan > 85 ? 'bg-rose-500' : ($persenSerapan > 50 ? 'bg-amber-500' : 'bg-emerald-600') }}"
                                 style="width: {{ min(100, $persenSerapan) }}%;"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-600">
                            <span>Serapan {{ $persenSerapan }}%</span>
                            <span class="font-semibold text-emerald-700">Rincian &rarr;</span>
                        </div>
                    </div>
                </a>
            </div>

            {{-- Menu Pintas Pembinaan & Pengawasan --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <a href="{{ route('monitoring.kegiatan-hima') }}" class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/30 transition shadow-2xs">
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">Tracking Kegiatan</div>
                        <div class="text-[11px] text-slate-500 truncate">Status &amp; izin PDF</div>
                    </div>
                </a>
                <a href="{{ route('monitoring.peminjaman-hima') }}" class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-sky-300 hover:bg-sky-50/30 transition shadow-2xs">
                    <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"></path></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">Rekap Sarpras</div>
                        <div class="text-[11px] text-slate-500 truncate">Ruang &amp; peralatan</div>
                    </div>
                </a>
                <a href="{{ route('lpj.index') }}" class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-300 hover:bg-emerald-50/30 transition shadow-2xs">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">Verifikasi LPJ</div>
                        <div class="text-[11px] text-slate-500 truncate">Laporan &amp; pengesahan</div>
                    </div>
                </a>
                <a href="{{ route('archive.index') }}" class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-slate-300 hover:bg-slate-50 transition shadow-2xs">
                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">Arsip Digital</div>
                        <div class="text-[11px] text-slate-500 truncate">Dokumen selesai</div>
                    </div>
                </a>
                <a href="{{ route('prestasi.index') }}" class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-amber-300 hover:bg-amber-50/30 transition shadow-2xs">
                    <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">Prestasi HIMA</div>
                        <div class="text-[11px] text-slate-500 truncate">Capaian mahasiswa</div>
                    </div>
                </a>
                <a href="{{ route('monitoring.sp') }}" class="flex items-center gap-2.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-rose-300 hover:bg-rose-50/30 transition shadow-2xs">
                    <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">Monitoring SP</div>
                        <div class="text-[11px] text-slate-500 truncate">Pembinaan &amp; sanksi</div>
                    </div>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Antrean Proposal Masuk & Antrean Sarpras --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Antrean Persetujuan Kegiatan HIMA</h3>
                                    <p class="text-xs text-slate-500">Permohonan kegiatan &amp; LPJ HIMA yang menunggu tindakan Anda saat ini.</p>
                                </div>
                            </div>
                            <a href="{{ route('verifikasi.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-700 hover:text-indigo-900 hover:underline shrink-0">
                                Lihat Semua &rarr;
                            </a>
                        </div>

                        <div class="space-y-3">
                            @forelse($antrianProposal as $p)
                                @php $badge = $p->jenis_pengajuan_badge; @endphp
                                <div class="p-4 rounded-2xl border border-slate-200/80 bg-slate-50/50 hover:bg-white hover:border-indigo-300 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-slate-900 text-sm">{{ $p->nama_kegiatan }}</span>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge['class'] }}">
                                                {{ $badge['icon'] }} {{ $badge['short_label'] }}
                                            </span>
                                            @if($p->state)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    {{ $p->state->label }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                            <span class="font-semibold text-slate-700">{{ $p->user->name ?? '-' }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $p->user?->effectiveProdi() ?? '-' }}</span>
                                            <span>&bull;</span>
                                            <span>Pelaksanaan: {{ $p->tanggal_mulai_kegiatan ? $p->tanggal_mulai_kegiatan->format('d/m/Y') : '-' }}</span>
                                            @if((float) $p->dana_diajukan > 0)
                                                <span>&bull;</span>
                                                <span class="font-mono font-semibold text-emerald-700">Rp {{ number_format((float) $p->dana_diajukan, 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('verifikasi.show', $p) }}"
                                       class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-2xs transition min-h-[38px]">
                                        <span>Telaah &amp; Proses</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            @empty
                                <div class="py-10 text-center space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center mx-auto">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                    <div class="text-sm font-bold text-slate-800">Semua antrean proposal bersih</div>
                                    <p class="text-xs text-slate-500">Tidak ada proposal HIMA yang menunggu verifikasi Anda saat ini.</p>
                                </div>
                            @endforelse
                        </div>

                        @if($isProdi && ($antrianTempatHima->count() > 0 || $antrianBarangHima->count() > 0))
                            <div class="pt-4 border-t border-slate-200 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        <h4 class="text-sm font-bold text-indigo-950">Antrean Peminjaman Sarpras &amp; Alat HIMA</h4>
                                    </div>
                                    <a href="{{ route('peminjaman.verifikasi.index') }}" class="text-xs font-bold text-indigo-700 hover:underline">Proses Sekarang &rarr;</a>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    @foreach($antrianTempatHima->take(4) as $pt)
                                        <a href="{{ route('peminjaman.verifikasi.index') }}" class="p-3 bg-indigo-50/70 hover:bg-indigo-100/70 border border-indigo-200 rounded-xl flex justify-between items-center gap-2 transition">
                                            <div class="min-w-0">
                                                <span class="inline-block px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold mb-1">RUANGAN</span>
                                                <div class="font-bold text-slate-900 truncate">{{ $pt->nama_kegiatan }}</div>
                                                <div class="text-slate-600 truncate">{{ $pt->ruangan->nama_ruangan ?? '-' }} &bull; {{ $pt->user->name }}</div>
                                            </div>
                                            <span class="font-mono font-bold text-indigo-800 shrink-0">{{ \Carbon\Carbon::parse($pt->tgl_mulai)->format('d/m') }}</span>
                                        </a>
                                    @endforeach
                                    @foreach($antrianBarangHima->take(4) as $pb)
                                        <a href="{{ route('peminjaman.verifikasi.index') }}" class="p-3 bg-amber-50/70 hover:bg-amber-100/70 border border-amber-200 rounded-xl flex justify-between items-center gap-2 transition">
                                            <div class="min-w-0">
                                                <span class="inline-block px-1.5 py-0.5 rounded bg-amber-600 text-white text-[10px] font-bold mb-1">ALAT</span>
                                                <div class="font-bold text-slate-900 truncate">{{ $pb->nama_kegiatan }}</div>
                                                <div class="text-slate-600 truncate">{{ count($pb->kebutuhan_barang ?? []) }} item &bull; {{ $pb->user->name }}</div>
                                            </div>
                                            <span class="font-mono font-bold text-amber-800 shrink-0">{{ \Carbon\Carbon::parse($pb->tgl_mulai)->format('d/m') }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Daftar HIMA Binaan --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">HIMA Binaan</h3>
                            <p class="text-xs text-slate-500">Organisasi himpunan mahasiswa dalam pembinaan Anda.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-100">
                            {{ $himaBinaan->count() }} Unit
                        </span>
                    </div>

                    <div class="space-y-3">
                        @forelse($himaBinaan as $hima)
                            @php
                                $saldoAwal = (float) ($hima->saldo_awal ?? 0);
                                $saldoSisa = (float) ($hima->saldo ?? 0);
                                $terpakai = max(0, $saldoAwal - $saldoSisa);
                                $persenHima = $saldoAwal > 0 ? round(($terpakai / $saldoAwal) * 100, 1) : 0;
                            @endphp
                            <div class="p-4 rounded-2xl border border-slate-200/90 bg-gradient-to-br from-white to-slate-50/80 hover:border-indigo-300 transition space-y-3">
                                <div class="flex items-start gap-3">
                                    @if($hima->hasCustomAvatar())
                                        <img src="{{ $hima->avatar_url }}" alt="{{ $hima->name }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-slate-800 text-white font-black text-xs flex items-center justify-center shrink-0">
                                            {{ $hima->effectiveKodeProdi() ?? strtoupper(substr($hima->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-sm text-slate-900 truncate">{{ $hima->name }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $hima->effectiveProdi() ?? '-' }} ({{ $hima->effectiveKodeProdi() ?? '-' }})</div>
                                        <div class="text-[11px] text-slate-600 mt-0.5">Ketua: <span class="font-semibold text-slate-800">{{ $hima->nama_ketua ?? 'Belum diisi' }}</span></div>
                                    </div>
                                </div>

                                <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100 space-y-1.5">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-600 font-medium">Sisa Kas Aktif</span>
                                        <span class="font-mono font-bold text-emerald-700">Rp {{ number_format($saldoSisa, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="w-full bg-emerald-100 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-1.5 rounded-full {{ $persenHima > 85 ? 'bg-rose-500' : ($persenHima > 50 ? 'bg-amber-500' : 'bg-emerald-600') }}"
                                             style="width: {{ min(100, $persenHima) }}%;"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[10px] text-slate-500">
                                        <span>Pagu: Rp {{ number_format($saldoAwal, 0, ',', '.') }}</span>
                                        <span>Terpakai {{ $persenHima }}%</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 pt-0.5">
                                    <a href="{{ route('monitoring.dana.show', $hima) }}"
                                       class="flex-1 text-center px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition">
                                        Rincian Dana &rarr;
                                    </a>
                                    @if($hima->file_sk)
                                        <a href="{{ route('dokumen.sk-ormawa', $hima) }}" target="_blank"
                                           class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold transition">
                                            SK
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 py-4 text-center">Belum ada akun HIMA terdaftar pada lingkup ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Agenda Kegiatan HIMA & Jadwal Kuliah (Cek Bentrok Akademik) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Agenda Kegiatan HIMA Mendatang</h3>
                                <p class="text-xs text-slate-500">Jadwal kegiatan yang telah diajukan HIMA binaan.</p>
                            </div>
                        </div>
                        <a href="{{ route('monitoring.kegiatan-hima') }}" class="text-xs font-bold text-indigo-700 hover:underline shrink-0">Rekap Lengkap &rarr;</a>
                    </div>
                    <div class="space-y-2.5 text-xs">
                        @forelse($jadwalKegiatanHima as $ag)
                            <div class="p-3 rounded-xl border border-slate-200/80 hover:border-indigo-200 bg-slate-50/40 flex items-center justify-between gap-3 transition">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-100 flex flex-col items-center justify-center shrink-0 text-indigo-700">
                                        <span class="text-xs font-black leading-none">{{ $ag->tanggal_mulai_kegiatan->format('d') }}</span>
                                        <span class="text-[10px] font-bold uppercase mt-0.5">{{ $ag->tanggal_mulai_kegiatan->format('M') }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate">{{ $ag->nama_kegiatan }}</div>
                                        <div class="text-slate-500 truncate">{{ $ag->user->name ?? '-' }} &bull; {{ $ag->state->label ?? '-' }}</div>
                                    </div>
                                </div>
                                <span class="font-mono text-[11px] font-semibold text-indigo-700 shrink-0">
                                    {{ $ag->tanggal_mulai_kegiatan->format('d/m/Y') }}
                                </span>
                            </div>
                        @empty
                            <p class="text-slate-500 text-center py-6">Belum ada agenda kegiatan mendatang.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Referensi Jadwal Perkuliahan Aktif</h3>
                            <p class="text-xs text-slate-500">Acuan pencegahan bentrok jadwal akademik saat verifikasi kegiatan &amp; ruangan HIMA.</p>
                        </div>
                    </div>
                    <div class="space-y-2.5 text-xs">
                        @forelse($jadwalKuliahAktif as $jk)
                            <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/40 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">{{ $jk->mata_kuliah }}</div>
                                    <div class="text-slate-500 truncate">
                                        {{ $jk->ruangan->nama_ruangan ?? '-' }} {{ $jk->prodi ? '• ' . $jk->prodi : '' }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-mono text-[11px] font-semibold text-slate-700 shrink-0">
                                    {{ \App\Models\JadwalKuliah::HARI[$jk->hari] ?? 'Hari ' . $jk->hari }}, {{ substr($jk->jam_mulai, 0, 5) }}-{{ substr($jk->jam_selesai, 0, 5) }}
                                </span>
                            </div>
                        @empty
                            <p class="text-slate-500 text-center py-6">Belum ada data jadwal perkuliahan tercatat oleh Sarpras.</p>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
