<div x-data="{ open: false, activeTab: 'alur', activeFaq: null }"
     @open-panduan-modal.window="open = true"
     @keydown.escape.window="open = false"
     x-cloak
     class="relative z-50">

    {{-- Backdrop Overlay --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @click="open = false"
         aria-hidden="true"></div>

    {{-- Modal Dialog --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0 scale-95 translate-y-3"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-3"
         class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 lg:p-8 flex items-center justify-center pointer-events-none"
         role="dialog"
         aria-modal="true"
         aria-labelledby="panduan-title">

        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-3xl w-full max-h-[90vh] flex flex-col pointer-events-auto overflow-hidden">
            
            {{-- Header modal panduan --}}
            <div class="bg-[#1e1b4b] text-white p-5 sm:p-6 border-b border-slate-800 relative shrink-0">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-14 h-14 min-w-[56px] max-w-[56px] rounded-2xl bg-indigo-800 border-2 border-amber-400 p-1 flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/maskot-itg-head.png') }}" class="w-full h-full object-contain rounded-xl max-w-full max-h-full block" alt="Si Ujang">
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold uppercase tracking-wider text-amber-300">Asisten Panduan SKIN ITG</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400/20 text-amber-200 border border-amber-400/30">Si Ujang</span>
                            </div>
                            <h2 id="panduan-title" class="text-lg sm:text-xl font-extrabold text-white tracking-tight mt-0.5">
                                Panduan Alur Perizinan &amp; Sistem Kemahasiswaan
                            </h2>
                            <p class="text-xs text-slate-200 mt-1 max-w-xl leading-relaxed">
                                @role('ormawa')
                                    Panduan pengajuan proposal kegiatan, peminjaman sarpras, persuratan digital, serta pelaporan LPJ bagi pengurus HIMA dan UKM.
                                @elserole('bem')
                                    Panduan penelaahan awal proposal kegiatan dan koordinasi program kerja ormawa untuk pengurus BEM.
                                @elserole('bpm')
                                    Panduan verifikasi anggaran legislatif, pengawasan anggaran seluruh ormawa, dan penerbitan surat peringatan untuk pengurus BPM.
                                @elserole('satgas_ppks')
                                    Panduan telaah matriks risiko R1–R5, berita acara R4, dan penerbitan Surat Peringatan (SP) etika oleh Satgas PPKPT.
                                @elserole('prodi')
                                    Panduan verifikasi izin kegiatan Himpunan Mahasiswa (HIMA) di tingkat Program Studi pada jalur SOTK Dua Kamar.
                                @elserole('dekanat')
                                    Panduan verifikasi izin kegiatan Himpunan Mahasiswa (HIMA) di tingkat Fakultas/Dekanat dan routing ke Satgas PPKPT (R3/R4) atau BKHM &amp; WR3 (R1/R2).
                                @elserole('bkhm')
                                    Panduan verifikasi tingkat institusi, verifikasi prestasi lomba, pengelolaan saldo kas ormawa, dan kurasi berita kampus.
                                @elserole('wr3')
                                    Panduan pengesahan tingkat pimpinan kampus, validasi surat peringatan, dan verifikasi tanda tangan digital QR institusi.
                                @elserole('bendahara')
                                    Panduan otorisasi pencairan dana termin, pengunggahan bukti transfer, dan rekapitulasi anggaran ormawa.
                                @elserole('sarpras')
                                    Panduan verifikasi peminjaman ruangan dan barang inventaris, serta pencegahan bentrok jadwal kuliah.
                                @elserole('admin')
                                    Panduan pengelolaan akun pengguna, konfigurasi kop surat resmi, dan evaluasi laporan kendala sistem.
                                @else
                                    Panduan alur perizinan kegiatan ormawa dan layanan mandiri mahasiswa Institut Teknologi Garut.
                                @endrole
                            </p>
                        </div>
                    </div>

                    <button type="button"
                            @click="open = false"
                            class="min-h-[44px] min-w-[44px] rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white flex items-center justify-center transition shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 cursor-pointer"
                            aria-label="Tutup panduan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Navigasi tab panduan --}}
                <div role="tablist" aria-label="Bagian panduan alur" class="flex items-center gap-1.5 mt-5 bg-slate-900/60 p-1 rounded-xl border border-indigo-700/60 max-w-md">
                    <button type="button"
                            role="tab"
                            :aria-selected="(activeTab === 'alur').toString()"
                            @click="activeTab = 'alur'"
                            :class="activeTab === 'alur' ? 'bg-amber-400 text-slate-900 font-bold' : 'text-slate-200 hover:text-white font-medium'"
                            class="flex-1 min-h-[44px] py-2 px-3 rounded-lg text-xs transition text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 cursor-pointer">
                        Peta Alur 7 Tahap
                    </button>
                    <button type="button"
                            role="tab"
                            :aria-selected="(activeTab === 'peran').toString()"
                            @click="activeTab = 'peran'"
                            :class="activeTab === 'peran' ? 'bg-amber-400 text-slate-900 font-bold' : 'text-slate-200 hover:text-white font-medium'"
                            class="flex-1 min-h-[44px] py-2 px-3 rounded-lg text-xs transition text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 cursor-pointer">
                        Panduan Peran
                    </button>
                    <button type="button"
                            role="tab"
                            :aria-selected="(activeTab === 'faq').toString()"
                            @click="activeTab = 'faq'"
                            :class="activeTab === 'faq' ? 'bg-amber-400 text-slate-900 font-bold' : 'text-slate-200 hover:text-white font-medium'"
                            class="flex-1 min-h-[44px] py-2 px-3 rounded-lg text-xs transition text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 cursor-pointer">
                        FAQ &amp; Kendala
                    </button>
                </div>
            </div>

            {{-- Body Modal --}}
            <div class="p-6 overflow-y-auto space-y-6 flex-1 text-slate-700 text-xs sm:text-sm">
                
                {{-- TAB 1: PETA ALUR 7 TAHAP --}}
                <div x-show="activeTab === 'alur'" class="space-y-4">
                    <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-4 text-xs text-blue-900 flex items-start gap-3">
                        <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <span class="font-bold block text-blue-950">Alur Standar Pengajuan Kegiatan &amp; Anggaran ITG</span>
                            <span>Setiap proposal melewati 7 tahapan resmi untuk menjamin akuntabilitas naskah, kesesuaian anggaran, dan legalitas izin kegiatan.</span>
                        </div>
                    </div>

                    <div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-200">
                        
                        {{-- Tahap 1 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">1</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Pengajuan Proposal &amp; RAB (Ormawa)</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800">Ormawa</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">Ormawa mengisi formulir serta instrumen <strong>Identifikasi Risiko &amp; Rekomendasi Satgas PPKPT (R1–R5)</strong> otomatis (tanpa centang manual). Barang murni tidak memerlukan form risiko kegiatan.</p>
                            </div>
                        </div>

                        {{-- Tahap 2 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-indigo-600 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">2</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Jalur Dua Kamar: HIMA (Prodi &rarr; Dekanat) vs UKM (BEM &rarr; BPM)</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-800">Prodi/Dekanat &amp; BEM/BPM</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1"><strong>HIMA</strong> diverifikasi oleh <strong>Kaprodi &rarr; Dekanat</strong> (tanpa BEM/BPM). <strong>UKM / Non-HIMA</strong> diverifikasi berjenjang melalui <strong>BEM &rarr; BPM</strong>.</p>
                            </div>
                        </div>

                        {{-- Tahap 3 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-indigo-700 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">3</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Klasifikasi Otomatis R1–R5 &amp; Lapisan Satgas PPKPT</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-800">Otomatis R1–R5</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1"><strong>R1</strong> jalur reguler, <strong>R2</strong> kirim notifikasi &amp; checklist ke Satgas, <strong>R3/R4</strong> wajib telaah &amp; rekomendasi tertulis Satgas PPKPT (R4 wajib berita acara), <strong>R5</strong> diblokir otomatis.</p>
                            </div>
                        </div>

                        {{-- Tahap 4 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-amber-600 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">4</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Telaah Satgas PPKPT &amp; Alur Info/Verifikasi BKHM–WR3</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800">Satgas &amp; BKHM</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">Untuk <strong>HIMA</strong>, pengesahan cukup sampai <strong>Dekanat</strong> (dan Satgas jika R3/R4) lalu langsung ke <strong>Bendahara</strong> dengan notifikasi informasi saja ke BKHM &amp; WR III. Untuk <strong>UKM</strong>, berkas diverifikasi berjenjang oleh BKHM lalu WR III.</p>
                            </div>
                        </div>

                        {{-- Tahap 5 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">5</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Pengesahan Pimpinan &amp; TTD Digital SHA-256 (WR3)</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">Wakil Rektor III</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">Wakil Rektor III menandatangani lembar persetujuan secara elektronik yang dilengkapi kode verifikasi QR resmi.</p>
                            </div>
                        </div>

                        {{-- Tahap 6 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-teal-600 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">6</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Pencairan Dana Bertahap / Termin (Bendahara)</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-teal-100 text-teal-800">Bendahara</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">Bendahara mentransfer dana termin ke rekening ormawa, mengunggah bukti transfer, dan sistem otomatis memotong saldo kas ormawa.</p>
                            </div>
                        </div>

                        {{-- Tahap 7 --}}
                        <div class="relative group">
                            <span class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-rose-600 text-white font-bold text-[10px] flex items-center justify-center ring-4 ring-white">7</span>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100/70 transition">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Pelaporan Pertanggungjawaban (LPJ 3 Format)</h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-800">Kaprodi &amp; Dekanat / BKHM</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">Ormawa mengunggah LPJ maksimal 14 hari kalender (Kegiatan, Barang, atau Lomba). Khusus <strong>HIMA</strong>, LPJ disahkan oleh <strong>Kaprodi &rarr; Dekanat</strong>; sedangkan <strong>UKM/Non-HIMA</strong> diverifikasi hingga BKHM.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: PANDUAN PERAN SAYA --}}
                <div x-show="activeTab === 'peran'" class="space-y-4">
                    
                    @role('ormawa')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center text-xs font-bold">1</span>
                                Pengajuan Proposal Cepat &amp; Generator Naskah (+ TOR)
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Anda dapat mengunggah naskah proposal PDF mandiri di menu <strong>Daftar Pengajuan</strong> atau memakai <strong>Generator Dokumen Proposal</strong> (dilengkapi opsi lampiran <strong>TOR Kegiatan</strong>). Untuk HIMA, alur persetujuan berjalan melalui <strong>Kaprodi &rarr; Dekanat</strong> dan lapisan Satgas PPKPT sesuai tingkat risiko (R1–R5).
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center text-xs font-bold">2</span>
                                Peminjaman Ruangan &amp; Sarana Prasarana
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Cek jadwal okupansi ruangan sebelum mengajukan kegiatan melalui menu <strong>Peminjaman Tempat &amp; Barang</strong>. Khusus <strong>HIMA</strong>, permohonan ruangan &amp; alat diverifikasi terlebih dahulu oleh <strong>Kaprodi</strong> sebelum ke Bagian <strong>Sarpras</strong>.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center text-xs font-bold">3</span>
                                Monitoring Pencairan &amp; Disiplin LPJ
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Perhatikan status tahapan termin dana Anda. Unggah berkas LPJ tepat waktu di menu <strong>Monitoring LPJ</strong> (HIMA disahkan oleh <strong>Kaprodi &rarr; Dekanat</strong>, UKM oleh BKHM) untuk menghindari Surat Peringatan (SP).
                            </p>
                        </div>
                    </div>
                    @endrole

                    @role('prodi')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-indigo-50/50 border-indigo-200">
                            <h4 class="font-bold text-indigo-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-200 text-indigo-900 flex items-center justify-center text-xs font-bold">1</span>
                                Pembina HIMA: ACC Proker, Proposal &amp; Peminjaman Sarpras
                            </h4>
                            <p class="text-xs text-indigo-900 mt-1 leading-relaxed">
                                Kaprodi menyetujui <strong>Program Kerja HIMA</strong>, menelaah proposal kegiatan HIMA Prodi sebelum ke Dekanat, serta memverifikasi permohonan <strong>Peminjaman Sarpras &amp; Alat HIMA</strong> sebelum diteruskan ke Bagian Sarpras.
                            </p>
                        </div>
                        <div class="border border-slate-200 rounded-2xl p-4 bg-emerald-50/50 border-emerald-200">
                            <h4 class="font-bold text-emerald-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-emerald-200 text-emerald-900 flex items-center justify-center text-xs font-bold">2</span>
                                Pengesahan LPJ &amp; Transparansi Dana HIMA Binaan
                            </h4>
                            <p class="text-xs text-emerald-900 mt-1 leading-relaxed">
                                Kaprodi memverifikasi tahap awal <strong>LPJ HIMA</strong> sebelum ke Dekanat, memantau realisasi pagu, sisa kas, &amp; bukti transfer pada menu <strong>Transparansi Dana HIMA</strong>, serta memonitor kegiatan, prestasi, arsip, dan SP di lingkup Prodi.
                            </p>
                        </div>
                    </div>
                    @endrole

                    @role('dekanat')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-indigo-50/50 border-indigo-200">
                            <h4 class="font-bold text-indigo-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-200 text-indigo-900 flex items-center justify-center text-xs font-bold">1</span>
                                Otorisasi Tingkat Fakultas (2 Fakultas &amp; 5 Prodi/HIMA)
                            </h4>
                            <p class="text-xs text-indigo-900 mt-1 leading-relaxed">
                                Dekanat mengesahkan pengajuan HIMA lintas prodi hingga tuntas di tingkat fakultas. Risiko <strong>R1/R2</strong> langsung diteruskan ke <strong>Bendahara</strong> (jika butuh dana) atau disahkan izinnya dengan pemberitahuan informasi ke <strong>BKHM &amp; WR3 (tanpa verifikasi)</strong>; risiko <strong>R3/R4</strong> melalui telaah <strong>Satgas PPKPT</strong> terlebih dahulu.
                            </p>
                        </div>
                        <div class="border border-slate-200 rounded-2xl p-4 bg-emerald-50/50 border-emerald-200">
                            <h4 class="font-bold text-emerald-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-emerald-200 text-emerald-900 flex items-center justify-center text-xs font-bold">2</span>
                                Pengesahan Final LPJ HIMA &amp; Transparansi Anggaran
                            </h4>
                            <p class="text-xs text-emerald-900 mt-1 leading-relaxed">
                                Dekanat memberikan pengesahan akhir (TTD Digital QR) untuk <strong>LPJ HIMA</strong> setelah diverifikasi Kaprodi, serta mengawasi serapan pagu, saldo kas, mutasi anggaran, dan prestasi seluruh HIMA di fakultas melalui <strong>Transparansi Dana HIMA</strong>.
                            </p>
                        </div>
                    </div>
                    @endrole

                    @hasanyrole('bem|bpm|satgas_ppks|bkhm|wr3')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold">1</span>
                                Penelaahan Berkas di Meja Verifikasi
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Seluruh berkas yang menunggu tindakan Anda terdaftar di menu <strong>Verifikasi Pengajuan</strong>. Anda dapat melihat pratinjau PDF proposal, rincian anggaran yang diajukan, serta riwayat catatan pemeriksa sebelumnya.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold">2</span>
                                Tindakan Persetujuan &amp; Catatan Revisi
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Jika berkas memerlukan perbaikan, gunakan opsi <strong>Kembalikan / Tolak</strong> dengan memberikan catatan yang konstruktif. Ormawa akan mendapatkan notifikasi real-time untuk segera memperbaikinya.
                            </p>
                        </div>

                        @role('wr3')
                        <div class="border border-slate-200 rounded-2xl p-4 bg-emerald-50/60 border-emerald-200">
                            <h4 class="font-bold text-emerald-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-emerald-200 text-emerald-900 flex items-center justify-center text-xs font-bold">3</span>
                                Pengesahan Elektronik &amp; QR Code
                            </h4>
                            <p class="text-xs text-emerald-900 mt-1 leading-relaxed">
                                Saat Wakil Rektor III menyetujui proposal atau surat peringatan, sistem secara otomatis menerbitkan stempel QR digital terenkripsi yang dapat dipindai oleh publik untuk validasi keaslian dokumen.
                            </p>
                        </div>
                        @endrole

                        @role('bpm')
                        <div class="border border-slate-200 rounded-2xl p-4 bg-amber-50/60 border-amber-200">
                            <h4 class="font-bold text-amber-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-amber-200 text-amber-900 flex items-center justify-center text-xs font-bold">3</span>
                                Monitoring Anggaran &amp; Penerbitan SP
                            </h4>
                            <p class="text-xs text-amber-900 mt-1 leading-relaxed">
                                Pantau serapan dana seluruh ormawa di menu <strong>Monitoring Anggaran</strong> (`/bpm/anggaran`), arahkan proposal berisiko ke Satgas PPKS (atau bypass ke BKHM), dan terbitkan Surat Peringatan parlemen bagi ormawa yang melanggar tata tertib.
                            </p>
                        </div>
                        @endrole

                        @role('satgas_ppks')
                        <div class="border border-slate-200 rounded-2xl p-4 bg-purple-50/60 border-purple-200">
                            <h4 class="font-bold text-purple-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-purple-200 text-purple-900 flex items-center justify-center text-xs font-bold">3</span>
                                Audit Izin PPKS &amp; Penerbitan SP Sanksi
                            </h4>
                            <p class="text-xs text-purple-900 mt-1 leading-relaxed">
                                Audit pakta integritas kegiatan mahasiswa yang memerlukan rekomendasi PPKS di menu <strong>Verifikasi Izin &amp; PPKS</strong>, dan terbitkan Surat Peringatan (SP) untuk <em>Mahasiswa Perorangan</em> maupun <em>Organisasi Mahasiswa (ORMAWA)</em> yang diteruskan ke WR3.
                            </p>
                        </div>
                        @endrole

                        @role('bkhm')
                        <div class="border border-slate-200 rounded-2xl p-4 bg-blue-50/60 border-blue-200">
                            <h4 class="font-bold text-blue-950 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-blue-200 text-blue-900 flex items-center justify-center text-xs font-bold">3</span>
                                Verifikasi Prestasi &amp; Pagu Anggaran
                            </h4>
                            <p class="text-xs text-blue-900 mt-1 leading-relaxed">
                                BKHM memverifikasi laporan prestasi mandiri mahasiswa umum di menu <strong>Tiket Prestasi</strong> (`/bkhm/tiket-prestasi`), mengelola pagu saldo kas tahunan ormawa, serta mengesahkan pelaporan 3 format LPJ.
                            </p>
                        </div>
                        @endrole
                    </div>
                    @endhasanyrole

                    @role('bendahara')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-teal-100 text-teal-800 flex items-center justify-center text-xs font-bold">1</span>
                                Antrean Siap Transfer Dana
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Proposal yang telah disetujui secara resmi oleh WR3 akan otomatis muncul di <strong>Dashboard Bendahara</strong> pada tabel <em>Antrean Siap Dicairkan</em>.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-teal-100 text-teal-800 flex items-center justify-center text-xs font-bold">2</span>
                                Pencairan Per-Termin &amp; Pemotongan Kas Otomatis
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Masukkan nominal yang dicairkan dan lampirkan bukti slip transfer. Saldo kas ormawa akan terpotong secara instan dan riwayat audit mutasi keuangan akan tercatat rapi.
                            </p>
                        </div>
                    </div>
                    @endrole

                    @role('sarpras')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold shrink-0">1</span>
                                Verifikasi Peminjaman Ruangan &amp; Inventaris
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Periksa antrean peminjaman ruangan dan barang di menu <strong>Verifikasi Peminjaman</strong>. Sistem menandai bentrok jadwal kuliah dan pemakaian aktif sebelum persetujuan diberikan.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold shrink-0">2</span>
                                Pengelolaan Master Ruangan, Barang &amp; Jadwal Kuliah
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Perbarui stok barang, daftar ruangan, serta jadwal perkuliahan mingguan secara berkala agar pengecekan ketersediaan otomatis tetap akurat bagi ormawa.
                            </p>
                        </div>
                    </div>
                    @endrole

                    @role('admin')
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold shrink-0">1</span>
                                Administrasi Akun &amp; Konfigurasi Institusi
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Kelola akun pengguna, berkas SK kepengurusan ormawa, dan konfigurasi kop surat resmi melalui menu <strong>Administrasi Sistem</strong>.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold shrink-0">2</span>
                                Pemantauan Read-Only &amp; Evaluasi Bug IT
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Admin memantau antrean verifikasi dan arsip dalam mode baca-saja, serta menindaklanjuti tiket kendala teknis yang diteruskan BKHM pada menu <strong>Evaluasi Bug IT</strong>.
                            </p>
                        </div>
                    </div>
                    @endrole

                    @if(!auth()->check() || auth()->user()->hasRole('mahasiswa'))
                    <div class="space-y-3">
                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs font-bold shrink-0">1</span>
                                Layanan Mandiri Mahasiswa Tanpa Login
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Mahasiswa dapat menyampaikan aspirasi ke BPM dan BKHM, menjadwalkan konseling personal rahasia, serta melaporkan prestasi atau pengajuan delegasi lomba langsung dari halaman utama Portal Layanan.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs font-bold shrink-0">2</span>
                                Pelacakan Status Tiket &amp; Verifikasi Dokumen
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Simpan kode tiket yang dikirim ke email setelah pengajuan untuk memantau balasan di menu <strong>Lacak Status Tiket</strong>. Keaslian surat atau proposal ber-QR Code dapat dicek melalui halaman <strong>Verifikasi Dokumen</strong>.
                            </p>
                        </div>

                        <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/70">
                            <h4 class="font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center text-xs font-bold shrink-0">3</span>
                                Pengajuan Kegiatan Melalui Akun HIMA / UKM / Ormawa
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Untuk mengurus perizinan kegiatan, proposal dana, peminjaman ruangan/barang, dan LPJ organisasi, pengurus HIMA atau UKM masuk menggunakan akun resmi organisasi masing-masing dan mengikuti 7 tahap alur verifikasi pada tab <strong>Peta Alur 7 Tahap</strong>.
                            </p>
                        </div>
                    </div>
                    @endif

                </div>

                {{-- TAB 3: FAQ & KENDALA --}}
                <div x-show="activeTab === 'faq'" class="space-y-3">
                    
                    <div class="border border-slate-200 rounded-2xl overflow-hidden transition">
                        <button type="button"
                                :aria-expanded="(activeFaq === 1).toString()"
                                @click="activeFaq = (activeFaq === 1 ? null : 1)"
                                class="w-full min-h-[44px] p-4 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 cursor-pointer">
                            <span>Berapa lama proses verifikasi proposal dari pengajuan hingga pencairan?</span>
                            <svg class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" :class="activeFaq === 1 ? 'rotate-180 text-indigo-600' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="activeFaq === 1" class="p-4 pt-3 text-xs text-slate-600 border-t border-slate-100 bg-slate-50/70 leading-relaxed">
                            Rata-rata alur verifikasi lengkap memerlukan waktu 3 hingga 5 hari kerja jika seluruh berkas dan rincian anggaran telah memenuhi syarat. Anda dapat memantau status alur secara langsung pada tabel pengajuan.
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-2xl overflow-hidden transition">
                        <button type="button"
                                :aria-expanded="(activeFaq === 2).toString()"
                                @click="activeFaq = (activeFaq === 2 ? null : 2)"
                                class="w-full min-h-[44px] p-4 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 cursor-pointer">
                            <span>Bagaimana jika tanggal pelaksanaan kegiatan sudah sangat mendesak?</span>
                            <svg class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" :class="activeFaq === 2 ? 'rotate-180 text-indigo-600' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="activeFaq === 2" class="p-4 pt-3 text-xs text-slate-600 border-t border-slate-100 bg-slate-50/70 leading-relaxed">
                            Sistem menampilkan penanda <em>Mendesak (H-3 atau H-7)</em> pada antrean verifikator. Pengurus juga dapat mengirim pengingat (<em>nudge</em>) setelah masa jeda 12 jam sejak pengajuan terakhir.
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-2xl overflow-hidden transition">
                        <button type="button"
                                :aria-expanded="(activeFaq === 3).toString()"
                                @click="activeFaq = (activeFaq === 3 ? null : 3)"
                                class="w-full min-h-[44px] p-4 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 cursor-pointer">
                            <span>Kapan pencairan termin berikutnya (termin 2) dapat diproses?</span>
                            <svg class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" :class="activeFaq === 3 ? 'rotate-180 text-indigo-600' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="activeFaq === 3" class="p-4 pt-3 text-xs text-slate-600 border-t border-slate-100 bg-slate-50/70 leading-relaxed">
                            Pencairan termin berikutnya dapat dilakukan setelah termin sebelumnya berstatus dicairkan dan pengurus ormawa telah mengonfirmasi pelaksanaan kegiatan tahap berjalan kepada unit keuangan/Bendahara.
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-2xl overflow-hidden transition">
                        <button type="button"
                                :aria-expanded="(activeFaq === 4).toString()"
                                @click="activeFaq = (activeFaq === 4 ? null : 4)"
                                class="w-full min-h-[44px] p-4 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 cursor-pointer">
                            <span>Apa yang harus dilakukan jika proposal dikembalikan atau ditolak?</span>
                            <svg class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" :class="activeFaq === 4 ? 'rotate-180 text-indigo-600' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="activeFaq === 4" class="p-4 pt-3 text-xs text-slate-600 border-t border-slate-100 bg-slate-50/70 leading-relaxed">
                            Buka halaman detail pengajuan, baca catatan revisi dari verifikator yang bersangkutan, klik tombol <strong>Edit</strong>, perbaiki rincian data atau berkas lampiran yang diminta, lalu ajukan kembali.
                        </div>
                    </div>

                </div>

            </div>

            {{-- Footer aksi modal --}}
            <div class="bg-slate-50 p-4 sm:p-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
                <div class="text-xs font-medium text-slate-600">
                    <span>SKIN Institut Teknologi Garut &bull; T.A. 2026/2027</span>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-end">
                    <a href="{{ route('informasi.index') }}" 
                       class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
                        <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span>Pusat Regulasi &amp; Berita</span>
                    </a>
                    <button @click="open = false" 
                            type="button"
                            class="inline-flex items-center justify-center min-h-[44px] px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 cursor-pointer">
                        Tutup Panduan
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
