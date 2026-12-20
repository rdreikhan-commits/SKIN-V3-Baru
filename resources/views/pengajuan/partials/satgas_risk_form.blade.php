@php
    $assessment = $pengajuan->satgasRiskAssessment ?? null;
    $idJson = old('satgas.identitas', $assessment?->identitas_json ?? []);
    $wkJson = old('satgas.waktu', $assessment?->waktu_json ?? []);
    $locJson = old('satgas.lokasi', $assessment?->lokasi_json ?? []);
    $psJson = old('satgas.peserta', $assessment?->peserta_json ?? []);
    $pdJson = old('satgas.pendamping', $assessment?->pendamping_json ?? []);
    $selJ = old('satgas.kode_j', $assessment?->kode_j ?? ['J03']);
    $selL = old('satgas.kode_l', $assessment?->kode_l ?? ['L01']);
    $selF = old('satgas.kode_f', $assessment?->kode_f ?? ['F01']);
    $selRK = old('satgas.kode_rk', $assessment?->kode_rk ?? ['RK01']);
    $selTR = old('satgas.kode_tr', $assessment?->kode_tr ?? ['TR01']);
    $selIN = old('satgas.kode_in', $assessment?->kode_in ?? []);
    $selE = old('satgas.kode_e', $assessment?->kode_e ?? ['E01']);
    $ansB = old('satgas.jawaban_b', $assessment?->jawaban_b ?? []);
    $docFiles = $assessment?->dokumen_files ?? [];
    $isDisabled = isset($blocking) && $blocking;

    $hasFlaggedB = collect($ansB)->contains(fn ($v) => in_array($v, ['ya', 'belum_tahu'], true));
    $initMenginap = $wkJson['menginap'] ?? 'tidak';
    $initDalamKampus = $locJson['dalam_area_kampus'] ?? 'ya';
    $initNeedsDetail = $hasFlaggedB || $initMenginap === 'ya' || $initDalamKampus === 'tidak';
@endphp

<div x-show="jenisPengajuan !== 'pengadaan_barang'" x-transition
     x-data="{
        simulating: false,
        simResult: null,
        aiPrompt: '',
        aiLoading: false,
        aiNotes: [],
        menginap: '{{ $initMenginap }}',
        dalamKampus: '{{ $initDalamKampus }}',
        activePreset: '{{ $initMenginap === 'ya' ? 'r4' : ($initDalamKampus === 'tidak' ? 'r3' : 'r1') }}',
        bebasSemuaB: {{ $hasFlaggedB ? 'false' : 'true' }},
        showAdvanced: {{ $initNeedsDetail ? 'true' : 'false' }},
        usiaBawah18: {{ (int) ($psJson['usia_di_bawah_18'] ?? 0) }},

        async analyzeWithAi() {
            if (!this.aiPrompt.trim() || this.aiLoading) return;
            this.aiLoading = true;
            this.aiNotes = [];
            try {
                const res = await fetch('{{ route('ai.satgas-suggest') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ description: this.aiPrompt.trim() })
                });
                if (res.ok) {
                    const data = await res.json();
                    this.activePreset = data.preset || 'r1';
                    this.menginap = data.menginap || 'tidak';
                    this.dalamKampus = data.dalam_area_kampus || 'ya';
                    this.showAdvanced = this.menginap === 'ya' || this.dalamKampus === 'tidak';
                    this.setCheckboxGroup('kode_j', data.kode_j || []);
                    this.setCheckboxGroup('kode_l', data.kode_l || []);
                    this.setCheckboxGroup('kode_f', data.kode_f || []);
                    this.setCheckboxGroup('kode_rk', data.kode_rk || []);
                    this.setCheckboxGroup('kode_tr', data.kode_tr || []);
                    this.setCheckboxGroup('kode_in', data.kode_in || []);
                    this.setCheckboxGroup('kode_e', data.kode_e || []);
                    this.setAllBClean(true);
                    this.aiNotes = data.reasons || [];
                    this.runSimulasi();
                }
            } catch (e) {} finally {
                this.aiLoading = false;
            }
        },

        setCheckboxGroup(groupName, allowedCodes) {
            this.$el.querySelectorAll(`input[name='satgas[${groupName}][]']`).forEach(el => {
                el.checked = allowedCodes.includes(el.value);
            });
        },

        setAllBClean(isClean) {
            this.bebasSemuaB = isClean;
            if (isClean) {
                this.$el.querySelectorAll(`input[name^='satgas[jawaban_b]'][value='tidak']`).forEach(el => {
                    el.checked = true;
                });
            }
        },

        applyPreset(preset) {
            this.activePreset = preset;
            if (preset === 'r1') {
                this.menginap = 'tidak';
                this.dalamKampus = 'ya';
                this.showAdvanced = false;
                this.setCheckboxGroup('kode_j', ['J03']);
                this.setCheckboxGroup('kode_l', ['L01']);
                this.setCheckboxGroup('kode_f', ['F01']);
                this.setCheckboxGroup('kode_rk', ['RK01']);
                this.setCheckboxGroup('kode_tr', ['TR01']);
                this.setCheckboxGroup('kode_e', ['E01']);
                this.setCheckboxGroup('kode_in', []);
            } else if (preset === 'r2') {
                this.menginap = 'tidak';
                this.dalamKampus = 'ya';
                this.showAdvanced = false;
                this.setCheckboxGroup('kode_j', ['J12']);
                this.setCheckboxGroup('kode_l', ['L01']);
                this.setCheckboxGroup('kode_f', ['F01']);
                this.setCheckboxGroup('kode_rk', ['RK01']);
                this.setCheckboxGroup('kode_tr', ['TR01']);
                this.setCheckboxGroup('kode_e', ['E01']);
                this.setCheckboxGroup('kode_in', []);
            } else if (preset === 'r3') {
                this.menginap = 'tidak';
                this.dalamKampus = 'tidak';
                this.showAdvanced = true;
                this.setCheckboxGroup('kode_j', ['J17']);
                this.setCheckboxGroup('kode_l', ['L08']);
                this.setCheckboxGroup('kode_f', ['F02']);
                this.setCheckboxGroup('kode_rk', ['RK01']);
                this.setCheckboxGroup('kode_tr', ['TR04']);
                this.setCheckboxGroup('kode_e', ['E03']);
                this.setCheckboxGroup('kode_in', []);
            } else if (preset === 'r4') {
                this.menginap = 'ya';
                this.dalamKampus = 'tidak';
                this.showAdvanced = true;
                this.setCheckboxGroup('kode_j', ['J24']);
                this.setCheckboxGroup('kode_l', ['L11']);
                this.setCheckboxGroup('kode_f', ['F06']);
                this.setCheckboxGroup('kode_rk', ['RK05']);
                this.setCheckboxGroup('kode_tr', ['TR04']);
                this.setCheckboxGroup('kode_e', ['E02']);
            }
            this.setAllBClean(true);
            this.runSimulasi();
        },

        async runSimulasi() {
            this.simulating = true;
            try {
                const form = this.$el.closest('form');
                const fd = new FormData(form);
                const res = await fetch('{{ route('pengajuan.simulasi-risiko') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: fd
                });
                if (res.ok) {
                    this.simResult = await res.json();
                }
            } catch (e) {} finally {
                this.simulating = false;
            }
        }
     }"
     class="p-5 sm:p-6 bg-slate-50 border border-indigo-200 rounded-2xl space-y-5 shadow-2xs">

    {{-- Header Ringkas & Tombol Cek Risiko --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-indigo-200/80 pb-4">
        <div class="flex items-start gap-3">
            <span class="w-10 h-10 rounded-xl bg-indigo-100 border border-indigo-200 text-indigo-700 flex items-center justify-center shrink-0 text-lg">🛡️</span>
            <div>
                <h4 class="font-bold text-base text-slate-900">Penilaian Risiko &amp; Kepatuhan Satgas PPKPT</h4>
                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                    Pilih pola kegiatan di bawah agar matriks terisi otomatis. Klasifikasi <strong>R1–R5</strong> menentukan apakah cukup reguler, hanya notifikasi, atau wajib verifikasi Satgas.
                </p>
            </div>
        </div>
        <button type="button" @click="runSimulasi()" :disabled="simulating"
                class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition cursor-pointer min-h-[38px]">
            <span x-text="simulating ? 'Menghitung...' : 'Cek Hasil Risiko (R1–R5)'"></span>
        </button>
    </div>

    {{-- Peta Ringkas Aturan Jalur R1–R5 --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]">
        <div class="p-2.5 rounded-xl bg-emerald-50/80 border border-emerald-200">
            <div class="font-extrabold text-emerald-900">R1 (0–14)</div>
            <div class="text-emerald-800 mt-0.5">Jalur reguler, tanpa Satgas</div>
        </div>
        <div class="p-2.5 rounded-xl bg-sky-50/80 border border-sky-200">
            <div class="font-extrabold text-sky-900">R2 (15–29)</div>
            <div class="text-sky-800 mt-0.5">Hanya notifikasi ke Satgas</div>
        </div>
        <div class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200">
            <div class="font-extrabold text-amber-900">R3 (30–59)</div>
            <div class="text-amber-800 mt-0.5">Wajib telaah &amp; surat Satgas</div>
        </div>
        <div class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200">
            <div class="font-extrabold text-rose-900">R4 (&ge;60 / Menginap)</div>
            <div class="text-rose-800 mt-0.5">Telaah mendalam + BA R4</div>
        </div>
        <div class="p-2.5 rounded-xl bg-red-50/90 border border-red-200 col-span-2 sm:col-span-1">
            <div class="font-extrabold text-red-900">R5 (Terlarang)</div>
            <div class="text-red-800 mt-0.5">Diblokir otomatis sistem</div>
        </div>
    </div>

    {{-- Asisten AI Pengisian Otomatis Matriks Risiko --}}
    <div class="p-4 rounded-xl bg-white border border-indigo-200/90 shadow-2xs space-y-2.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h5 class="text-xs font-extrabold text-indigo-900 uppercase tracking-wide flex items-center gap-1.5">
                    <span>✨ Asisten AI: Isi Otomatis dari Deskripsi Kegiatan</span>
                </h5>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Contoh: <em>"Makrab HIMASI di villa Garut, menginap 2 hari naik bus, 80 peserta"</em> &mdash; AI memilihkan kode matriks, lalu <strong>SatgasRiskEngine</strong> menghitung skor resmi.
                </p>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            <input type="text" x-model="aiPrompt"
                   @keydown.enter.prevent="analyzeWithAi()"
                   placeholder="Ceritakan singkat jenis acara, lokasi, jam, transportasi, menginap/tidak..."
                   class="flex-1 text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 px-3 py-2">
            <button type="button" @click="analyzeWithAi()" :disabled="aiLoading || !aiPrompt.trim()"
                    class="shrink-0 px-4 py-2 rounded-xl bg-slate-900 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-bold transition cursor-pointer">
                <span x-text="aiLoading ? 'Menganalisa...' : 'Analisa &amp; Isi Otomatis'"></span>
            </button>
        </div>
        <div x-show="aiNotes.length > 0" x-cloak class="p-2.5 rounded-lg bg-indigo-50/70 border border-indigo-100 text-[11px] text-indigo-950 space-y-1">
            <template x-for="(note, nidx) in aiNotes" :key="nidx">
                <div class="flex items-start gap-1.5">
                    <span class="font-bold">&bull;</span>
                    <span x-text="note"></span>
                </div>
            </template>
        </div>
    </div>

    {{-- Live Hasil Simulasi --}}
    <div x-show="simResult" x-cloak class="p-4 rounded-xl border border-indigo-200 bg-white shadow-xs space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold text-slate-600 uppercase">Hasil Prediksi:</span>
                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border" :class="simResult?.kategori_meta?.badge_class" x-text="simResult?.kategori_meta?.nama"></span>
                <span class="text-xs font-semibold text-slate-700">Skor: <strong x-text="simResult?.skor_total"></strong></span>
            </div>
            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold"
                  :class="{
                      'bg-emerald-50 text-emerald-800 border border-emerald-200': simResult?.kategori_akhir === 'R1',
                      'bg-sky-50 text-sky-800 border border-sky-200': simResult?.kategori_akhir === 'R2',
                      'bg-amber-50 text-amber-900 border border-amber-200': simResult?.kategori_akhir === 'R3',
                      'bg-rose-50 text-rose-900 border border-rose-200': simResult?.kategori_akhir === 'R4',
                      'bg-red-600 text-white': simResult?.kategori_akhir === 'R5'
                  }"
                  x-text="simResult?.kategori_akhir === 'R1' ? '✓ Reguler — Tanpa Antrean Satgas' : (simResult?.kategori_akhir === 'R2' ? 'ℹ Hanya Notifikasi Satgas (Lanjut Reguler)' : (simResult?.kategori_akhir === 'R5' ? '⛔ Diblokir Sistem' : '🛡️ Wajib Verifikasi Satgas PPKPT'))">
            </span>
        </div>
        <div class="text-xs text-slate-700" x-text="simResult?.kategori_meta?.tindakan"></div>
        <template x-if="simResult?.larangan_alasan?.length">
            <div class="p-2.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-800">
                <strong>R5 Diblokir:</strong> <span x-text="simResult.larangan_alasan.join(' | ')"></span>
            </div>
        </template>
        <template x-if="simResult?.alasan_tahan?.length">
            <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <strong>Perlu Dilengkapi:</strong> <span x-text="simResult.alasan_tahan.join(' | ')"></span>
            </div>
        </template>
        <div class="text-[11px] text-slate-600 flex flex-wrap gap-4 pt-1 border-t border-slate-100">
            <span>Pendamping Min: <strong x-text="simResult?.kontrol_status?.pendamping_min ?? 0"></strong></span>
            <span>Pendamping Sah: <strong x-text="simResult?.kontrol_status?.pendamping_aktual ?? 0"></strong></span>
            <span x-show="simResult?.butuh_izin_orang_tua" class="text-rose-700 font-bold">Wajib Surat Izin Orang Tua</span>
        </div>
    </div>

    {{-- STEP 1: Pilih Pola Kegiatan (1-Klik Auto-Fill) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
            <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">1. Pilih Pola Kegiatan (Isi Otomatis)</h5>
            <span class="text-[11px] text-slate-500">1 klik otomatis mengisi jenis, lokasi, dan kode standar</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <button type="button" @click="applyPreset('r1')"
                    :class="activePreset === 'r1' ? 'border-emerald-500 bg-emerald-50/70 ring-1 ring-emerald-500' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100/70'"
                    class="p-3 rounded-xl border text-left transition cursor-pointer flex flex-col justify-between gap-1.5">
                <div>
                    <div class="font-bold text-slate-900">Rapat / Seminar Kampus</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Dalam kampus, jam kerja siang hari</div>
                </div>
                <span class="inline-block self-start px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">R1 • Tanpa Antrean Satgas</span>
            </button>
            <button type="button" @click="applyPreset('r2')"
                    :class="activePreset === 'r2' ? 'border-sky-500 bg-sky-50/70 ring-1 ring-sky-500' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100/70'"
                    class="p-3 rounded-xl border text-left transition cursor-pointer flex flex-col justify-between gap-1.5">
                <div>
                    <div class="font-bold text-slate-900">Workshop / Acara / Lomba</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Skala ramai / pelantikan di kampus</div>
                </div>
                <span class="inline-block self-start px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800">R2 • Hanya Notifikasi Satgas</span>
            </button>
            <button type="button" @click="applyPreset('r3')"
                    :class="activePreset === 'r3' ? 'border-amber-500 bg-amber-50/70 ring-1 ring-amber-500' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100/70'"
                    class="p-3 rounded-xl border text-left transition cursor-pointer flex flex-col justify-between gap-1.5">
                <div>
                    <div class="font-bold text-slate-900">Luar Kampus / Kunjungan</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Luar ITG / luar jam / akhir pekan</div>
                </div>
                <span class="inline-block self-start px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900">R3 • Wajib Telaah Satgas</span>
            </button>
            <button type="button" @click="applyPreset('r4')"
                    :class="activePreset === 'r4' ? 'border-rose-500 bg-rose-50/70 ring-1 ring-rose-500' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100/70'"
                    class="p-3 rounded-xl border text-left transition cursor-pointer flex flex-col justify-between gap-1.5">
                <div>
                    <div class="font-bold text-slate-900">LDK / Kaderisasi / Menginap</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Menginap, &gt;21.00, atau kaderisasi</div>
                </div>
                <span class="inline-block self-start px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-900">R4 • Telaah &amp; Berita Acara</span>
            </button>
        </div>
    </div>

    {{-- STEP 2: Data Inti & Penyaring Cepat --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">2. Data Pelaksana, Jadwal &amp; Lokasi Utama</h5>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <x-input-label value="Ketua Pelaksana *" />
                <x-text-input name="satgas[identitas][ketua_pelaksana]" type="text" class="mt-1 block w-full text-xs"
                              :value="$idJson['ketua_pelaksana'] ?? auth()->user()->nama_ketua ?? ''" :disabled="$isDisabled" />
            </div>
            <div>
                <x-input-label value="NIM Ketua Pelaksana" />
                <x-text-input name="satgas[identitas][nim_ketua_pelaksana]" type="text" class="mt-1 block w-full text-xs font-mono"
                              :value="$idJson['nim_ketua_pelaksana'] ?? auth()->user()->nim_ketua ?? ''" :disabled="$isDisabled" />
            </div>
            <div>
                <x-input-label value="Kontak Darurat 24 Jam (WA) *" />
                <x-text-input name="satgas[identitas][kontak]" type="text" class="mt-1 block w-full text-xs"
                              :value="$idJson['kontak'] ?? old('kontak_pic_ppks', $pengajuan->kontak_pic_ppks ?? '')" placeholder="0812xxxxxxxx" :disabled="$isDisabled" />
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
            <div>
                <x-input-label value="Jam Mulai (WIB)" />
                <x-text-input name="satgas[waktu][jam_mulai]" type="time" class="mt-1 block w-full text-xs" :value="$wkJson['jam_mulai'] ?? '08:00'" />
            </div>
            <div>
                <x-input-label value="Jam Selesai (WIB)" />
                <x-text-input name="satgas[waktu][jam_selesai]" type="time" class="mt-1 block w-full text-xs" :value="$wkJson['jam_selesai'] ?? '15:00'" />
            </div>
            <div>
                <x-input-label value="Area Lokasi" />
                <select name="satgas[lokasi][dalam_area_kampus]" x-model="dalamKampus" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                    <option value="ya">Dalam Kampus ITG</option>
                    <option value="tidak">Luar Kampus ITG</option>
                </select>
            </div>
            <div>
                <x-input-label value="Menginap?" />
                <select name="satgas[waktu][menginap]" x-model="menginap" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                    <option value="tidak">Tidak Menginap</option>
                    <option value="ya">Ya (Menginap)</option>
                    <option value="belum_diketahui">Belum Diketahui</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2">
                <x-input-label value="Nama Lokasi / Ruangan *" />
                <x-text-input name="satgas[lokasi][nama_lokasi]" type="text" class="mt-1 block w-full text-xs" :value="$locJson['nama_lokasi'] ?? 'Aula Institut Teknologi Garut'" />
            </div>
            <div>
                <x-input-label value="Est. Mahasiswa Peserta" />
                <x-text-input name="satgas[peserta][mahasiswa_peserta]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['mahasiswa_peserta'] ?? 20" />
            </div>
            <div>
                <x-input-label value="Est. Panitia" />
                <x-text-input name="satgas[peserta][mahasiswa_panitia]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['mahasiswa_panitia'] ?? 5" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3" x-show="dalamKampus === 'tidak' || menginap === 'ya'" x-cloak>
            <div x-show="dalamKampus === 'tidak'">
                <x-input-label value="Alamat Lengkap Lokasi Luar Kampus" />
                <x-text-input name="satgas[lokasi][alamat]" type="text" class="mt-1 block w-full text-xs" :value="$locJson['alamat'] ?? ''" placeholder="Alamat lengkap lokasi kegiatan..." />
            </div>
            <div x-show="menginap === 'ya'">
                <x-input-label value="Jumlah Malam Menginap" />
                <x-text-input name="satgas[waktu][jumlah_malam]" type="number" min="1" class="mt-1 block w-full text-xs" :value="$wkJson['jumlah_malam'] ?? 1" />
            </div>
        </div>

        <div class="flex flex-wrap gap-4 text-xs pt-2 border-t border-slate-100">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[waktu][hari_nonoperasional]" value="1" {{ !empty($wkJson['hari_nonoperasional']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Sabtu–Minggu / Hari Libur</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[waktu][perjalanan_setelah_21]" value="1" {{ !empty($wkJson['perjalanan_setelah_21']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Perjalanan setelah jam 21.00</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[peserta][mahasiswa_baru]" value="1" {{ !empty($psJson['mahasiswa_baru']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Melibatkan Maba</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[peserta][calon_anggota]" value="1" {{ !empty($psJson['calon_anggota']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Calon Anggota Kaderisasi</span>
            </label>
        </div>

        {{-- Pengaturan Menginap Kondisional (hanya muncul kalau Menginap = Ya) --}}
        <div x-show="menginap === 'ya'" x-cloak class="p-3 bg-rose-50/70 border border-rose-200 rounded-xl space-y-2">
            <x-input-label value="Pengaturan Menginap (IN01–IN12) — Wajib diisi jika menginap" class="text-rose-900 font-bold" />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-1.5 text-[11px]">
                @foreach($satgasConfig['menginap'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-white">
                        <input type="checkbox" name="satgas[kode_in][]" value="{{ $code }}" {{ in_array($code, (array)$selIN, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-rose-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Tombol Buka Detail Matriks Lanjutan (Tersembunyi agar tetap rapi) --}}
        <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-500">Kode jenis, lokasi, transportasi, pendamping &amp; mitra sudah otomatis disesuaikan dari pola kegiatan.</span>
            <button type="button" @click="showAdvanced = !showAdvanced"
                    class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 text-[11px] font-bold text-slate-700 transition cursor-pointer">
                <span x-text="showAdvanced ? 'Tutup Detail Matriks ▲' : 'Atur Detail Matriks (Opsional) ▼'"></span>
            </button>
        </div>

        {{-- Panel Detail Lanjutan (DOM tetap hadir sehingga semua nilai otomatis selalu terkirim) --}}
        <div x-show="showAdvanced" x-cloak class="pt-3 border-t border-slate-200 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <x-input-label value="Sifat Kegiatan (A12)" />
                    <select name="satgas[identitas][sifat_kegiatan]" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                        <option value="nonakademik" {{ ($idJson['sifat_kegiatan'] ?? 'nonakademik') === 'nonakademik' ? 'selected' : '' }}>Nonakademik</option>
                        <option value="akademik" {{ ($idJson['sifat_kegiatan'] ?? '') === 'akademik' ? 'selected' : '' }}>Akademik</option>
                        <option value="kombinasi" {{ ($idJson['sifat_kegiatan'] ?? '') === 'kombinasi' ? 'selected' : '' }}>Kombinasi</option>
                    </select>
                </div>
                <div>
                    <x-input-label value="Keikutsertaan (A13)" />
                    <select name="satgas[identitas][keikutsertaan]" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                        <option value="sukarela" {{ ($idJson['keikutsertaan'] ?? 'sukarela') === 'sukarela' ? 'selected' : '' }}>Sukarela</option>
                        <option value="wajib_akademik" {{ ($idJson['keikutsertaan'] ?? '') === 'wajib_akademik' ? 'selected' : '' }}>Wajib Akademik</option>
                        <option value="wajib_organisasi" {{ ($idJson['keikutsertaan'] ?? '') === 'wajib_organisasi' ? 'selected' : '' }}>Wajib Organisasi</option>
                    </select>
                </div>
                <div>
                    <x-input-label value="Periode Kegiatan (A17)" />
                    <select name="satgas[identitas][periode]" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                        <option value="insidental" {{ ($idJson['periode'] ?? 'insidental') === 'insidental' ? 'selected' : '' }}>Insidental</option>
                        <option value="rutin" {{ ($idJson['periode'] ?? '') === 'rutin' ? 'selected' : '' }}>Rutin</option>
                        <option value="berkala" {{ ($idJson['periode'] ?? '') === 'berkala' ? 'selected' : '' }}>Berkala</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <x-input-label value="Uraian Tujuan Kegiatan / TOR (A11)" />
                    <textarea name="satgas[identitas][tujuan]" rows="2" class="mt-1 block w-full border-gray-300 rounded-md text-xs" placeholder="Jelaskan tujuan utama kegiatan...">{{ $idJson['tujuan'] ?? '' }}</textarea>
                </div>
                <div>
                    <x-input-label value="Ringkasan Rundown Sesi &amp; Jeda Istirahat (A15 / W15)" />
                    <textarea name="satgas[identitas][rundown_ringkas]" rows="2" class="mt-1 block w-full border-gray-300 rounded-md text-xs" placeholder="Cth: 08.00-10.00 Materi, 10.00-10.15 Istirahat...">{{ $idJson['rundown_ringkas'] ?? '' }}</textarea>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <x-input-label value="Dosen / Tendik (P03–P04)" />
                    <x-text-input name="satgas[peserta][dosen]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['dosen'] ?? 0" />
                </div>
                <div>
                    <x-input-label value="Eksternal (P05)" />
                    <x-text-input name="satgas[peserta][eksternal]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['eksternal'] ?? 0" />
                </div>
                <div>
                    <x-input-label value="Peserta Usia &lt; 18 Th (P08)" />
                    <x-text-input name="satgas[peserta][usia_di_bawah_18]" type="number" min="0" x-model="usiaBawah18" class="mt-1 block w-full text-xs" :value="$psJson['usia_di_bawah_18'] ?? 0" />
                </div>
                <div>
                    <x-input-label value="Faskes Terdekat (LOC11)" />
                    <x-text-input name="satgas[lokasi][faskes_terdekat]" type="text" class="mt-1 block w-full text-xs" :value="$locJson['faskes_terdekat'] ?? 'Klinik ITG / RSUD dr. Slamet'" />
                </div>
            </div>

            <div class="flex flex-wrap gap-4 text-xs">
                <label class="inline-flex items-center gap-1.5">
                    <input type="checkbox" name="satgas[waktu][istirahat_tidak_memadai]" value="1" {{ !empty($wkJson['istirahat_tidak_memadai']) ? 'checked' : '' }} class="rounded border-gray-300 text-rose-600">
                    <span>Istirahat tidak memadai (T14)</span>
                </label>
                <label class="inline-flex items-center gap-1.5">
                    <input type="checkbox" name="satgas[peserta][kebutuhan_akomodasi]" value="ya" {{ ($psJson['kebutuhan_akomodasi'] ?? '') === 'ya' ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                    <span>Ada Kebutuhan Akomodasi Khusus (P09)</span>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <x-input-label value="Jenis Kegiatan (J01–J40, J99)" />
                    <div class="mt-1 grid grid-cols-2 gap-1 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                        @foreach($satgasConfig['jenisKegiatan'] as $code => $item)
                            <label class="inline-flex items-start gap-1.5 p-0.5 rounded hover:bg-slate-50">
                                <input type="checkbox" name="satgas[kode_j][]" value="{{ $code }}" {{ in_array($code, (array)$selJ, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                                <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-text-input name="satgas[uraian_j99]" type="text" class="mt-1.5 block w-full text-xs" :value="old('satgas.uraian_j99', $assessment?->uraian_j99)" placeholder="Uraikan jika memilih J99 (Lainnya)..." />
                </div>

                <div>
                    <x-input-label value="Kategori Lokasi (L01–L25, L99)" />
                    <div class="mt-1 grid grid-cols-2 gap-1 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                        @foreach($satgasConfig['lokasi'] as $code => $item)
                            <label class="inline-flex items-start gap-1.5 p-0.5 rounded hover:bg-slate-50">
                                <input type="checkbox" name="satgas[kode_l][]" value="{{ $code }}" {{ in_array($code, (array)$selL, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                                <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <x-input-label value="Aktivitas Fisik / Metode (F01–F27, F99)" />
                    <div class="mt-1 grid grid-cols-2 gap-1 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                        @foreach($satgasConfig['aktivitasFisik'] as $code => $item)
                            <label class="inline-flex items-start gap-1.5 p-0.5 rounded hover:bg-slate-50 {{ ($item['min'] ?? '') === 'R5' ? 'text-rose-700 font-semibold' : '' }}">
                                <input type="checkbox" name="satgas[kode_f][]" value="{{ $code }}" {{ in_array($code, (array)$selF, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                                <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <x-input-label value="Relasi Kuasa &amp; Pembinaan (RK01–RK17)" />
                    <div class="mt-1 grid grid-cols-2 gap-1 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                        @foreach($satgasConfig['relasiKuasa'] as $code => $item)
                            <label class="inline-flex items-start gap-1.5 p-0.5 rounded hover:bg-slate-50 {{ ($item['min'] ?? '') === 'R5' ? 'text-rose-700 font-semibold' : '' }}">
                                <input type="checkbox" name="satgas[kode_rk][]" value="{{ $code }}" {{ in_array($code, (array)$selRK, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                                <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <x-input-label value="Transportasi / Perjalanan (TR01–TR15)" />
                    <div class="mt-1 grid grid-cols-2 gap-1 max-h-32 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                        @foreach($satgasConfig['transportasi'] as $code => $item)
                            <label class="inline-flex items-start gap-1.5 p-0.5 rounded hover:bg-slate-50">
                                <input type="checkbox" name="satgas[kode_tr][]" value="{{ $code }}" {{ in_array($code, (array)$selTR, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                                <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <x-input-label value="Pihak Eksternal / Mitra (E01–E14)" />
                    <div class="mt-1 grid grid-cols-2 gap-1 max-h-32 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                        @foreach($satgasConfig['mitra'] as $code => $item)
                            <label class="inline-flex items-start gap-1.5 p-0.5 rounded hover:bg-slate-50">
                                <input type="checkbox" name="satgas[kode_e][]" value="{{ $code }}" {{ in_array($code, (array)$selE, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                                <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <x-input-label value="Pendamping Tersedia? (D01)" />
                    <select name="satgas[pendamping][tersedia]" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                        <option value="tidak" {{ ($pdJson['tersedia'] ?? 'tidak') === 'tidak' ? 'selected' : '' }}>Tidak</option>
                        <option value="ya" {{ ($pdJson['tersedia'] ?? '') === 'ya' ? 'selected' : '' }}>Ya</option>
                    </select>
                </div>
                <div>
                    <x-input-label value="Jumlah Pendamping Sah" />
                    <x-text-input name="satgas[pendamping][jumlah_institusi]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$pdJson['jumlah_institusi'] ?? 0" />
                </div>
                <div>
                    <x-input-label value="Status Surat Tugas (D08)" />
                    <select name="satgas[pendamping][status_surat_tugas]" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                        <option value="belum_terbit" {{ ($pdJson['status_surat_tugas'] ?? 'belum_terbit') === 'belum_terbit' ? 'selected' : '' }}>Belum Terbit</option>
                        <option value="sah" {{ ($pdJson['status_surat_tugas'] ?? '') === 'sah' ? 'selected' : '' }}>Sah / Sudah Terbit</option>
                        <option value="tidak_berlaku" {{ ($pdJson['status_surat_tugas'] ?? '') === 'tidak_berlaku' ? 'selected' : '' }}>Tidak Berlaku</option>
                    </select>
                </div>
                <div>
                    <x-input-label value="Nomor Surat Tugas (D07)" />
                    <x-text-input name="satgas[pendamping][nomor_surat_tugas]" type="text" class="mt-1 block w-full text-xs" :value="$pdJson['nomor_surat_tugas'] ?? ''" placeholder="Cth: 012/ST-WR3/2026" />
                </div>
            </div>
        </div>
    </div>

    {{-- STEP 3: Deklarasi Bebas 22 Unsur Terlarang (1-Klik Aman) --}}
    <div class="bg-white rounded-xl border border-rose-200 p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h5 class="text-xs font-extrabold uppercase tracking-wider text-rose-900">3. Deklarasi Bebas Unsur Terlarang (B01–B22)</h5>
                <p class="text-[11px] text-slate-600">Satu klik konfirmasi bahwa kegiatan bebas dari kekerasan, perpeloncoan, SARA, &amp; unsur terlarang (B01–B22).</p>
            </div>
            <button type="button" @click="setAllBClean(!bebasSemuaB)"
                    class="shrink-0 px-3 py-1.5 rounded-lg border text-[11px] font-bold transition cursor-pointer"
                    :class="bebasSemuaB ? 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100' : 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'">
                <span x-text="bebasSemuaB ? 'Periksa Satu per Satu (22 Poin)' : 'Tandai Semua Bebas (1 Klik)'"></span>
            </button>
        </div>

        <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition text-xs"
               :class="bebasSemuaB ? 'bg-emerald-50/70 border-emerald-300 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700'">
            <input type="checkbox" :checked="bebasSemuaB" @change="setAllBClean($event.target.checked)"
                   class="mt-0.5 rounded border-emerald-500 text-emerald-600">
            <span>
                <strong>Saya menyatakan seluruh 22 poin unsur terlarang Satgas PPKPT (B01–B22) berstatus TIDAK ADA</strong> pada kegiatan ini (tanpa kekerasan fisik/psikis/seksual, perpeloncoan, konsumsi miras/narkoba, atau intimidasi).
            </span>
        </label>

        <div x-show="!bebasSemuaB" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-2 max-h-64 overflow-y-auto p-2 border border-slate-100 rounded-lg text-xs">
            @foreach($satgasConfig['unsurTerlarang'] as $bCode => $bLabel)
                @php $currentAns = $ansB[$bCode] ?? 'tidak'; @endphp
                <div class="flex items-center justify-between gap-2 p-2 rounded bg-slate-50 border border-slate-200/70">
                    <span class="text-[11px] font-medium text-slate-800"><strong>{{ $bCode }}</strong> {{ $bLabel }}</span>
                    <div class="flex items-center gap-2 shrink-0 text-[11px]">
                        <label class="inline-flex items-center gap-1 text-emerald-800 font-semibold">
                            <input type="radio" name="satgas[jawaban_b][{{ $bCode }}]" value="tidak" {{ $currentAns === 'tidak' ? 'checked' : '' }} :required="jenisPengajuan !== 'pengadaan_barang'">
                            <span>Tidak</span>
                        </label>
                        <label class="inline-flex items-center gap-1 text-rose-700 font-semibold">
                            <input type="radio" name="satgas[jawaban_b][{{ $bCode }}]" value="ya" {{ $currentAns === 'ya' ? 'checked' : '' }}>
                            <span>Ya</span>
                        </label>
                        <label class="inline-flex items-center gap-1 text-amber-700">
                            <input type="radio" name="satgas[jawaban_b][{{ $bCode }}]" value="belum_tahu" {{ $currentAns === 'belum_tahu' ? 'checked' : '' }}>
                            <span>Belum tahu</span>
                        </label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- STEP 4: Lampiran Kondisional & Pernyataan Digital --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
            <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">4. Berkas Mitigasi &amp; Pernyataan Digital</h5>
            <span class="text-[11px] text-slate-500">Hanya berkas relevan yang muncul sesuai pola kegiatan</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            @php
                $paktaDigitalDefault = old('satgas.pakta_digital_otomatis', $assessment ? (! empty(($assessment->identitas_json ?? [])['pakta_digital_otomatis']) ? '1' : '0') : '1');
            @endphp
            <div x-show="activePreset !== 'r1' || menginap === 'ya' || dalamKampus === 'tidak' || showAdvanced" x-cloak
                 x-data="{ paktaDigital: {{ $paktaDigitalDefault === '1' || $paktaDigitalDefault === 1 || $paktaDigitalDefault === true ? 'true' : 'false' }} }"
                 class="md:col-span-2 p-3 rounded-lg border border-emerald-200 bg-emerald-50/50 space-y-2">
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="satgas[pakta_digital_otomatis]" value="1" x-model="paktaDigital"
                           class="mt-0.5 rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="font-bold text-emerald-950">⚡ Terbitkan Pakta Integritas PPKPT Digital Otomatis (PDF Sistem — Tanpa Upload Scan)</span>
                        <p class="text-[11px] text-emerald-800 mt-0.5">
                            Dengan mencentang persetujuan Ketua Organisasi &amp; Ketua Pelaksana di bawah, sistem otomatis menerbitkan PDF Pakta Integritas resmi (DOC06) ber-QR verifikasi.
                        </p>
                    </div>
                </label>
                <div x-show="!paktaDigital" x-cloak class="pt-1">
                    <x-input-label value="Atau Unggah Scan Pakta Integritas Manual (PDF, Opsional jika Pakta Digital aktif)" />
                    <input name="file_pakta_ppks" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs bg-white" />
                </div>
                @if(!empty($docFiles['file_pakta_ppks']) || !empty($pengajuan?->file_pakta_ppks))
                    <span class="block text-[11px] text-emerald-700 font-semibold">✓ Berkas Pakta manual sudah tersimpan</span>
                @endif
            </div>
            <div x-show="activePreset === 'r3' || activePreset === 'r4' || menginap === 'ya' || dalamKampus === 'tidak' || showAdvanced" x-cloak>
                <x-input-label value="SOP Kegiatan / Mitigasi Risiko (PDF, Wajib R3–R4)" />
                <input name="file_sop_kegiatan" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
                @if(!empty($docFiles['file_sop_kegiatan']))
                    <span class="text-[11px] text-emerald-700 font-semibold">✓ Berkas SOP sudah tersimpan</span>
                @endif
            </div>
            <div x-show="activePreset === 'r4' || menginap === 'ya' || showAdvanced" x-cloak>
                <x-input-label value="Rencana Tanggap Darurat / Surat Tugas Pendamping (PDF)" />
                <input name="file_tanggap_darurat" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
                @if(!empty($docFiles['file_tanggap_darurat']))
                    <span class="text-[11px] text-emerald-700 font-semibold">✓ Berkas Tanggap Darurat tersimpan</span>
                @endif
            </div>
            <div x-show="menginap === 'ya' || usiaBawah18 > 0 || showAdvanced" x-cloak>
                <x-input-label value="Surat Izin Orang Tua / Wali (PDF, Wajib R4 / Peserta &lt;18 Th)" />
                <input name="file_izin_orang_tua" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
                @if(!empty($docFiles['file_izin_orang_tua']))
                    <span class="text-[11px] text-emerald-700 font-semibold">✓ Berkas Izin Orang Tua sudah tersimpan</span>
                @endif
            </div>
        </div>

        <div x-show="activePreset === 'r1' && menginap === 'tidak' && dalamKampus === 'ya' && !showAdvanced"
             class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 text-[11px] text-emerald-900">
            Kegiatan rutin dalam kampus (R1) tidak memerlukan lampiran mitigasi tambahan. Centang pernyataan di bawah lalu langsung simpan/ajukan.
        </div>

        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2.5 text-xs">
            <p class="italic text-slate-800 leading-relaxed">
                “Saya menyatakan data dan rundown kegiatan benar, tidak mengandung unsur kekerasan atau unsur terlarang, bersedia memenuhi mitigasi dan rekomendasi Satgas, serta mengajukan penilaian ulang jika terjadi perubahan substantif dan melaporkan insiden melalui kanal resmi ITG.”
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                <label class="flex items-start gap-2 font-semibold text-indigo-950">
                    <input type="checkbox" name="satgas[pernyataan_ketua_org_setuju]" value="1"
                           {{ !empty(old('satgas.pernyataan_ketua_org_setuju', $assessment?->pernyataan_ketua_org['disetujui'] ?? false)) ? 'checked' : '' }}
                           class="mt-0.5 rounded border-indigo-400 text-indigo-600">
                    <span>Disetujui Ketua Organisasi ({{ auth()->user()->nama_ketua ?? auth()->user()->name }})</span>
                </label>
                <label class="flex items-start gap-2 font-semibold text-indigo-950">
                    <input type="checkbox" name="satgas[pernyataan_ketua_pelaksana_setuju]" value="1"
                           {{ !empty(old('satgas.pernyataan_ketua_pelaksana_setuju', $assessment?->pernyataan_ketua_pelaksana['disetujui'] ?? false)) ? 'checked' : '' }}
                           class="mt-0.5 rounded border-indigo-400 text-indigo-600">
                    <span>Disetujui Ketua Pelaksana Kegiatan</span>
                </label>
            </div>
        </div>
    </div>
</div>
