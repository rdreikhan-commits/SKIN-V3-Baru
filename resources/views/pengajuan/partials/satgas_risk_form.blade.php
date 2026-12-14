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
@endphp

<div x-show="jenisPengajuan !== 'pengadaan_barang'" x-transition
     x-data="{
        simulating: false,
        simResult: null,
        menginap: '{{ $wkJson['menginap'] ?? 'tidak' }}',
        dalamKampus: '{{ $locJson['dalam_area_kampus'] ?? 'ya' }}',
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
     class="p-5 bg-slate-50 border-2 border-indigo-200 rounded-2xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-indigo-200 pb-4">
        <div class="flex items-start gap-3">
            <span class="text-2xl">🛡️</span>
            <div>
                <h4 class="font-bold text-base text-slate-900">Identifikasi Risiko &amp; Rekomendasi Satgas PPKPT</h4>
                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                    Klasifikasi otomatis <strong>R1–R5</strong> menggantikan centang manual. Barang murni tanpa kegiatan tidak memerlukan formulir ini.
                </p>
            </div>
        </div>
        <button type="button" @click="runSimulasi()" :disabled="simulating"
                class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
            <span x-text="simulating ? 'Menghitung...' : 'Simulasikan Risiko (R1–R5)'"></span>
        </button>
    </div>

    {{-- Live Hasil Simulasi --}}
    <div x-show="simResult" x-cloak class="p-4 rounded-xl border bg-white shadow-xs space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Hasil Simulasi:</span>
                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border" :class="simResult?.kategori_meta?.badge_class" x-text="simResult?.kategori_meta?.nama"></span>
                <span class="text-xs font-semibold text-slate-700">Skor Total: <strong x-text="simResult?.skor_total"></strong></span>
            </div>
            <span class="text-xs font-semibold text-indigo-700" x-text="simResult?.kategori_meta?.tindakan"></span>
        </div>
        <template x-if="simResult?.larangan_alasan?.length">
            <div class="p-2.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-800">
                <strong>R5 Diblokir:</strong> <span x-text="simResult.larangan_alasan.join(' | ')"></span>
            </div>
        </template>
        <template x-if="simResult?.alasan_tahan?.length">
            <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <strong>Ditahan / Perlu Dilengkapi:</strong> <span x-text="simResult.alasan_tahan.join(' | ')"></span>
            </div>
        </template>
        <div class="text-[11px] text-slate-600 flex flex-wrap gap-4 pt-1">
            <span>Pendamping Min: <strong x-text="simResult?.kontrol_status?.pendamping_min ?? 0"></strong></span>
            <span>Pendamping Sah: <strong x-text="simResult?.kontrol_status?.pendamping_aktual ?? 0"></strong></span>
            <span x-show="simResult?.butuh_izin_orang_tua" class="text-rose-700 font-bold">Wajib Surat Izin Orang Tua</span>
        </div>
    </div>

    {{-- A. Identitas & Rundown (A01-A18) --}}
    <div class="p-4 bg-white rounded-xl border border-slate-200 space-y-4">
        <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">A. Identitas Pelaksana, Sifat &amp; Rundown (A01–A18)</h5>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <x-input-label value="Ketua Pelaksana (A10) *" />
                <x-text-input name="satgas[identitas][ketua_pelaksana]" type="text" class="mt-1 block w-full text-xs"
                              :value="$idJson['ketua_pelaksana'] ?? auth()->user()->nama_ketua ?? ''" :disabled="$isDisabled" />
            </div>
            <div>
                <x-input-label value="NIM Ketua Pelaksana" />
                <x-text-input name="satgas[identitas][nim_ketua_pelaksana]" type="text" class="mt-1 block w-full text-xs font-mono"
                              :value="$idJson['nim_ketua_pelaksana'] ?? auth()->user()->nim_ketua ?? ''" :disabled="$isDisabled" />
            </div>
            <div>
                <x-input-label value="Kontak Darurat 24 Jam (A09) *" />
                <x-text-input name="satgas[identitas][kontak]" type="text" class="mt-1 block w-full text-xs"
                              :value="$idJson['kontak'] ?? old('kontak_pic_ppks', $pengajuan->kontak_pic_ppks ?? '')" placeholder="0812xxxxxxxx" :disabled="$isDisabled" />
            </div>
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
                <textarea name="satgas[identitas][rundown_ringkas]" rows="2" class="mt-1 block w-full border-gray-300 rounded-md text-xs" placeholder="Cth: 08.00-10.00 Materi 1, 10.00-10.15 Istirahat, ...">{{ $idJson['rundown_ringkas'] ?? '' }}</textarea>
            </div>
        </div>
    </div>

    {{-- B. Waktu (W01-W15) & Lokasi (LOC01-LOC15) --}}
    <div class="p-4 bg-white rounded-xl border border-slate-200 space-y-4">
        <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">B. Waktu Pelaksanaan &amp; Lokasi (W01–W15 &amp; LOC01–LOC15)</h5>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div>
                <x-input-label value="Jam Mulai (W02 WIB)" />
                <x-text-input name="satgas[waktu][jam_mulai]" type="time" class="mt-1 block w-full text-xs" :value="$wkJson['jam_mulai'] ?? '08:00'" />
            </div>
            <div>
                <x-input-label value="Jam Selesai (W04 WIB)" />
                <x-text-input name="satgas[waktu][jam_selesai]" type="time" class="mt-1 block w-full text-xs" :value="$wkJson['jam_selesai'] ?? '15:00'" />
            </div>
            <div>
                <x-input-label value="Menginap? (W13)" />
                <select name="satgas[waktu][menginap]" x-model="menginap" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                    <option value="tidak">Tidak</option>
                    <option value="ya">Ya (Menginap)</option>
                    <option value="belum_diketahui">Belum Diketahui (Tahan)</option>
                </select>
            </div>
            <div x-show="menginap === 'ya'" x-cloak>
                <x-input-label value="Jumlah Malam (W14)" />
                <x-text-input name="satgas[waktu][jumlah_malam]" type="number" min="1" class="mt-1 block w-full text-xs" :value="$wkJson['jumlah_malam'] ?? 1" />
            </div>
        </div>

        <div class="flex flex-wrap gap-4 text-xs pt-1">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[waktu][hari_nonoperasional]" value="1" {{ !empty($wkJson['hari_nonoperasional']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Hari nonoperasional / Sabtu–Minggu / Libur (T07)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[waktu][perjalanan_setelah_21]" value="1" {{ !empty($wkJson['perjalanan_setelah_21']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Ada perjalanan resmi setelah pukul 21.00 (T13)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[waktu][istirahat_tidak_memadai]" value="1" {{ !empty($wkJson['istirahat_tidak_memadai']) ? 'checked' : '' }} class="rounded border-gray-300 text-rose-600">
                <span>Istirahat tidak memadai (T14)</span>
            </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
            <div>
                <x-input-label value="Nama Lokasi (LOC01)" />
                <x-text-input name="satgas[lokasi][nama_lokasi]" type="text" class="mt-1 block w-full text-xs" :value="$locJson['nama_lokasi'] ?? 'Aula Institut Teknologi Garut'" />
            </div>
            <div>
                <x-input-label value="Dalam Area Kampus ITG? (LOC06)" />
                <select name="satgas[lokasi][dalam_area_kampus]" x-model="dalamKampus" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                    <option value="ya">Ya (Dalam Kampus ITG)</option>
                    <option value="tidak">Tidak (Luar Kampus ITG)</option>
                </select>
            </div>
            <div>
                <x-input-label value="Fasilitas Kesehatan Terdekat (LOC11)" />
                <x-text-input name="satgas[lokasi][faskes_terdekat]" type="text" class="mt-1 block w-full text-xs" :value="$locJson['faskes_terdekat'] ?? 'Klinik ITG / RSUD dr. Slamet'" />
            </div>
            <div class="md:col-span-3" x-show="dalamKampus === 'tidak'" x-cloak>
                <x-input-label value="Alamat Lengkap Lokasi Luring (LOC02)" />
                <x-text-input name="satgas[lokasi][alamat]" type="text" class="mt-1 block w-full text-xs" :value="$locJson['alamat'] ?? ''" placeholder="Alamat lengkap lokasi kegiatan..." />
            </div>
        </div>

        <div>
            <x-input-label value="Kategori Lokasi (L01–L25, L99) — boleh pilih lebih dari satu" />
            <div class="mt-1.5 grid grid-cols-2 md:grid-cols-4 gap-1.5 max-h-40 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                @foreach($satgasConfig['lokasi'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-slate-50">
                        <input type="checkbox" name="satgas[kode_l][]" value="{{ $code }}" {{ in_array($code, (array)$selL, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- C. Jenis Kegiatan (J), Aktivitas Fisik (F), Peserta (PS), Relasi Kuasa (RK) --}}
    <div class="p-4 bg-white rounded-xl border border-slate-200 space-y-4">
        <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">C. Jenis Kegiatan, Aktivitas Fisik, Peserta &amp; Relasi Kuasa</h5>

        <div>
            <x-input-label value="Jenis Kegiatan (J01–J40, J99) — pilih semua yang relevan" />
            <div class="mt-1.5 grid grid-cols-2 md:grid-cols-4 gap-1.5 max-h-44 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                @foreach($satgasConfig['jenisKegiatan'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-slate-50">
                        <input type="checkbox" name="satgas[kode_j][]" value="{{ $code }}" {{ in_array($code, (array)$selJ, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
            <x-text-input name="satgas[uraian_j99]" type="text" class="mt-1.5 block w-full text-xs" :value="old('satgas.uraian_j99', $assessment?->uraian_j99)" placeholder="Jika memilih J99 (Lainnya), uraikan jenis kegiatan di sini..." />
        </div>

        <div>
            <x-input-label value="Aktivitas Fisik / Metode (F01–F27, F99)" />
            <div class="mt-1.5 grid grid-cols-2 md:grid-cols-4 gap-1.5 max-h-40 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                @foreach($satgasConfig['aktivitasFisik'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-slate-50 {{ ($item['min'] ?? '') === 'R5' ? 'text-rose-700 font-semibold' : '' }}">
                        <input type="checkbox" name="satgas[kode_f][]" value="{{ $code }}" {{ in_array($code, (array)$selF, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 pt-2 border-t border-slate-100">
            <div>
                <x-input-label value="Mahasiswa Peserta (P01)" />
                <x-text-input name="satgas[peserta][mahasiswa_peserta]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['mahasiswa_peserta'] ?? 20" />
            </div>
            <div>
                <x-input-label value="Mahasiswa Panitia (P02)" />
                <x-text-input name="satgas[peserta][mahasiswa_panitia]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['mahasiswa_panitia'] ?? 5" />
            </div>
            <div>
                <x-input-label value="Dosen / Tendik (P03–P04)" />
                <x-text-input name="satgas[peserta][dosen]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['dosen'] ?? 0" />
            </div>
            <div>
                <x-input-label value="Eksternal (P05)" />
                <x-text-input name="satgas[peserta][eksternal]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['eksternal'] ?? 0" />
            </div>
            <div>
                <x-input-label value="Usia < 18 Tahun (P08)" />
                <x-text-input name="satgas[peserta][usia_di_bawah_18]" type="number" min="0" class="mt-1 block w-full text-xs" :value="$psJson['usia_di_bawah_18'] ?? 0" />
            </div>
        </div>

        <div class="flex flex-wrap gap-4 text-xs">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[peserta][mahasiswa_baru]" value="1" {{ !empty($psJson['mahasiswa_baru']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Melibatkan Mahasiswa Baru (P10 / PS08)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[peserta][calon_anggota]" value="1" {{ !empty($psJson['calon_anggota']) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Calon Anggota Kaderisasi (P11 / PS09)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="satgas[peserta][kebutuhan_akomodasi]" value="ya" {{ ($psJson['kebutuhan_akomodasi'] ?? '') === 'ya' ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span>Ada Kebutuhan Akomodasi Khusus (P09)</span>
            </label>
        </div>

        <div>
            <x-input-label value="Relasi Kuasa &amp; Pembinaan (RK01–RK17)" />
            <div class="mt-1.5 grid grid-cols-1 md:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                @foreach($satgasConfig['relasiKuasa'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-slate-50 {{ ($item['min'] ?? '') === 'R5' ? 'text-rose-700 font-semibold' : '' }}">
                        <input type="checkbox" name="satgas[kode_rk][]" value="{{ $code }}" {{ in_array($code, (array)$selRK, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- D. Transportasi, Menginap (Kondisional) & Mitra --}}
    <div class="p-4 bg-white rounded-xl border border-slate-200 space-y-4">
        <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">D. Transportasi (TR), Menginap (IN) &amp; Mitra Eksternal (E)</h5>

        <div>
            <x-input-label value="Transportasi / Perjalanan (TR01–TR15)" />
            <div class="mt-1.5 grid grid-cols-2 md:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                @foreach($satgasConfig['transportasi'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-slate-50">
                        <input type="checkbox" name="satgas[kode_tr][]" value="{{ $code }}" {{ in_array($code, (array)$selTR, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div x-show="menginap === 'ya'" x-cloak class="p-3 bg-rose-50/70 border border-rose-200 rounded-lg space-y-2">
            <x-input-label value="Pengaturan Menginap (IN01–IN12) — Muncul karena W13 = Ya" class="text-rose-900 font-bold" />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-1.5 text-[11px]">
                @foreach($satgasConfig['menginap'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-white">
                        <input type="checkbox" name="satgas[kode_in][]" value="{{ $code }}" {{ in_array($code, (array)$selIN, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-rose-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <x-input-label value="Pihak Eksternal / Mitra (E01–E14)" />
            <div class="mt-1.5 grid grid-cols-2 md:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-2 border border-slate-200 rounded-lg text-[11px]">
                @foreach($satgasConfig['mitra'] as $code => $item)
                    <label class="inline-flex items-start gap-1.5 p-1 rounded hover:bg-slate-50">
                        <input type="checkbox" name="satgas[kode_e][]" value="{{ $code }}" {{ in_array($code, (array)$selE, true) ? 'checked' : '' }} class="mt-0.5 rounded border-gray-300 text-indigo-600">
                        <span><strong>{{ $code }}</strong> {{ $item['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- E. Checklist Unsur Terlarang (B01-B22) --}}
    <div class="p-4 bg-white rounded-xl border border-rose-200 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h5 class="text-xs font-extrabold uppercase tracking-wider text-rose-900">E. Checklist Unsur Terlarang (B01–B22) — Wajib Dijawab Manual</h5>
                <p class="text-[11px] text-slate-600">Satu jawaban <strong>Ya</strong> langsung memicu <strong>R5 (Blokir)</strong>. Jawaban <strong>Belum tahu</strong> menahan proses sampai diklarifikasi.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 max-h-72 overflow-y-auto p-2 border border-slate-100 rounded-lg text-xs">
            @foreach($satgasConfig['unsurTerlarang'] as $bCode => $bLabel)
                @php $currentAns = $ansB[$bCode] ?? null; @endphp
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

    {{-- F. Pendamping Institusi (D01-D14), Lampiran Dokumen & Pernyataan Digital --}}
    <div class="p-4 bg-white rounded-xl border border-slate-200 space-y-4">
        <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">F. Pendamping Institusi (D01–D14), Lampiran Kontrol &amp; Pernyataan Digital</h5>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <x-input-label value="Pendamping Tersedia? (D01)" />
                <select name="satgas[pendamping][tersedia]" class="mt-1 block w-full border-gray-300 rounded-md text-xs">
                    <option value="tidak" {{ ($pdJson['tersedia'] ?? 'tidak') === 'tidak' ? 'selected' : '' }}>Tidak</option>
                    <option value="ya" {{ ($pdJson['tersedia'] ?? '') === 'ya' ? 'selected' : '' }}>Ya</option>
                </select>
            </div>
            <div>
                <x-input-label value="Jumlah Pendamping Sah Institusi" />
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

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-xs">
            <div>
                <x-input-label value="Pakta Integritas Panitia / PPKPT (PDF, Wajib R2–R4)" />
                <input name="file_pakta_ppks" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
                @if(!empty($docFiles['file_pakta_ppks']) || !empty($pengajuan?->file_pakta_ppks))
                    <span class="text-[11px] text-emerald-700 font-semibold">✓ Berkas Pakta sudah tersimpan</span>
                @endif
            </div>
            <div>
                <x-input-label value="Surat Izin Orang Tua / Wali (PDF, Wajib jika skor/risiko tinggi atau peserta <18 th)" />
                <input name="file_izin_orang_tua" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
                @if(!empty($docFiles['file_izin_orang_tua']))
                    <span class="text-[11px] text-emerald-700 font-semibold">✓ Berkas Izin Orang Tua sudah tersimpan</span>
                @endif
            </div>
            <div>
                <x-input-label value="SOP Kegiatan / Mitigasi Risiko (PDF, Wajib R3–R4)" />
                <input name="file_sop_kegiatan" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
            </div>
            <div>
                <x-input-label value="Rencana Tanggap Darurat / Surat Tugas Pendamping (PDF)" />
                <input name="file_tanggap_darurat" type="file" accept=".pdf" class="mt-1 block w-full border border-gray-300 rounded p-1.5 text-xs" />
            </div>
        </div>

        {{-- Pernyataan Digital (Redaksi Resmi PDF Halaman 9) --}}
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
