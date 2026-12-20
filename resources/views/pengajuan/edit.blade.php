<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ Auth::user()->isHima() ? __('Edit / Revisi Pengajuan Dana Non-Akademik') : __('Edit / Revisi Pengajuan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 max-w-2xl mx-auto">
                    
                    @if($pengajuan->state->name === 'rejected')
                        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-md">
                            <h3 class="font-bold text-red-700">Catatan Revisi/Penolakan:</h3>
                            <p class="text-red-600 mt-1">
                                @php
                                    $rejectHistory = $pengajuan->histori()->whereHas('state', function($q) {
                                        $q->where('name', 'rejected');
                                    })->latest()->first();
                                @endphp
                                {{ $rejectHistory ? $rejectHistory->catatan : 'Silakan perbaiki proposal Anda dan upload ulang.' }}
                            </p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('pengajuan.update', $pengajuan) }}" enctype="multipart/form-data"
                          x-data="{ 
                            jenisPengajuan: '{{ old('jenis_pengajuan', $pengajuan->jenis_pengajuan ?? 'kegiatan') }}'
                          }">
                        @csrf
                        @method('PUT')

                        <!-- Pilihan Jenis Pengajuan -->
                        <div class="mb-5">
                            <x-input-label :value="__('Kategori / Jenis Pengajuan')" class="mb-2" />
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="relative flex flex-col p-3 rounded-xl border-2 cursor-pointer transition select-none"
                                       :class="jenisPengajuan === 'kegiatan' ? 'border-indigo-600 bg-indigo-50/70 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                                    <input type="radio" name="jenis_pengajuan" value="kegiatan" x-model="jenisPengajuan" class="sr-only">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xl">🎪</span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-indigo-100 text-indigo-800">Kegiatan</span>
                                    </div>
                                    <div class="font-bold text-xs text-slate-900">Kegiatan Mahasiswa</div>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Melalui Satgas PPKS</p>
                                </label>

                                <label class="relative flex flex-col p-3 rounded-xl border-2 cursor-pointer transition select-none"
                                       :class="jenisPengajuan === 'pengadaan_barang' ? 'border-emerald-600 bg-emerald-50/70 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                                    <input type="radio" name="jenis_pengajuan" value="pengadaan_barang" x-model="jenisPengajuan" class="sr-only">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xl">📦</span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Inventaris</span>
                                    </div>
                                    <div class="font-bold text-xs text-slate-900">Pengadaan Barang</div>
                                    <p class="text-[10px] text-emerald-700 font-semibold mt-0.5">Bypass Satgas PPKS</p>
                                </label>

                                <label class="relative flex flex-col p-3 rounded-xl border-2 cursor-pointer transition select-none"
                                       :class="jenisPengajuan === 'pendanaan_lomba' ? 'border-amber-600 bg-amber-50/70 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300'">
                                    <input type="radio" name="jenis_pengajuan" value="pendanaan_lomba" x-model="jenisPengajuan" class="sr-only">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xl">🏆</span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-amber-100 text-amber-800">Delegasi</span>
                                    </div>
                                    <div class="font-bold text-xs text-slate-900">Pendanaan Lomba</div>
                                    <p class="text-[10px] text-emerald-700 font-semibold mt-0.5">Bypass Satgas PPKS</p>
                                </label>
                            </div>
                            <x-input-error :messages="$errors->get('jenis_pengajuan')" class="mt-2" />
                        </div>

                        <!-- Nama Kegiatan -->
                        <div class="mb-4">
                            <label class="block font-medium text-sm text-gray-700 mb-1">
                                <span x-show="jenisPengajuan === 'kegiatan'">Nama Kegiatan</span>
                                <span x-show="jenisPengajuan === 'pengadaan_barang'" style="display: none;" x-cloak>Nama Pengadaan / Kebutuhan Inventaris</span>
                                <span x-show="jenisPengajuan === 'pendanaan_lomba'" style="display: none;" x-cloak>Nama Kompetisi &amp; Delegasi Lomba</span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <x-text-input id="nama_kegiatan" class="block mt-1 w-full" type="text" name="nama_kegiatan" :value="old('nama_kegiatan', $pengajuan->nama_kegiatan)" required />
                            <x-input-error :messages="$errors->get('nama_kegiatan')" class="mt-2" />
                        </div>

                        <!-- Program Kerja Terkait -->
                        @if(!Auth::user()->isHima() || \App\Models\HimaFiturSetting::isAktif('proker'))
                        <div class="mb-4">
                            <x-input-label for="program_kerja_id" :value="__('Program Kerja Terkait (Opsional)')" />
                            <select id="program_kerja_id" name="program_kerja_id" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="">-- Tidak Terkait / Di Luar Program Kerja Tahunan --</option>
                                @foreach($prokers ?? [] as $proker)
                                    <option value="{{ $proker->id }}" {{ (string)old('program_kerja_id', $pengajuan->program_kerja_id) === (string)$proker->id ? 'selected' : '' }}>
                                        {{ $proker->nama_proker }} (Rencana: {{ \Carbon\Carbon::parse($proker->rencana_pelaksanaan)->format('d/m/Y') }})
                                    </option>
                                @endforeach
                            </select>
                            @if(count($prokers ?? []) === 0)
                                <p class="text-xs text-indigo-600 mt-1">💡 Belum memiliki program kerja tahunan? Daftarkan proker Anda di <a href="{{ route('proker.create') }}" class="underline font-semibold" target="_blank">Menu Program Kerja</a>.</p>
                            @else
                                <p class="text-xs text-gray-500 mt-1">Pilih proker tahunan ormawa Anda untuk memudahkan monitoring realisasi oleh BPM dan BKHM.</p>
                            @endif
                            <x-input-error :messages="$errors->get('program_kerja_id')" class="mt-2" />
                        </div>
                        @endif

                        <!-- Tanggal Pelaksanaan Kegiatan -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <x-input-label for="tanggal_mulai_kegiatan" :value="__('Tanggal Mulai Kegiatan (Opsional)')" />
                                <x-text-input id="tanggal_mulai_kegiatan" class="block mt-1 w-full" type="date" name="tanggal_mulai_kegiatan" :value="old('tanggal_mulai_kegiatan', $pengajuan->tanggal_mulai_kegiatan ? \Carbon\Carbon::parse($pengajuan->tanggal_mulai_kegiatan)->format('Y-m-d') : '')" onchange="document.getElementById('tanggal_selesai_kegiatan').min = this.value" />
                                <x-input-error :messages="$errors->get('tanggal_mulai_kegiatan')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="tanggal_selesai_kegiatan" :value="__('Tanggal Selesai Kegiatan (Opsional)')" />
                                <x-text-input id="tanggal_selesai_kegiatan" class="block mt-1 w-full" type="date" name="tanggal_selesai_kegiatan" :value="old('tanggal_selesai_kegiatan', $pengajuan->tanggal_selesai_kegiatan ? \Carbon\Carbon::parse($pengajuan->tanggal_selesai_kegiatan)->format('Y-m-d') : '')" :min="old('tanggal_mulai_kegiatan', $pengajuan->tanggal_mulai_kegiatan ? \Carbon\Carbon::parse($pengajuan->tanggal_mulai_kegiatan)->format('Y-m-d') : '')" />
                                <x-input-error :messages="$errors->get('tanggal_selesai_kegiatan')" class="mt-2" />
                            </div>
                            <div class="col-span-1 md:col-span-2 -mt-2">
                                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded p-2">
                                    💡 <strong>Urgensi Pencairan:</strong> Mengisi tanggal pelaksanaan kegiatan akan menampilkan indikator hitung mundur (H-X) pada antrean verifikator sehingga proposal dapat diprioritaskan sebelum acara berlangsung.
                                </p>
                            </div>
                        </div>

                        <!-- Dana Diajukan -->
                        <div class="mb-4">
                            <x-input-label for="dana_diajukan" :value="__('Dana Diajukan (Rp)')" />
                            <x-text-input id="dana_diajukan" class="block mt-1 w-full [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" type="number" name="dana_diajukan" :value="old('dana_diajukan', $pengajuan->dana_diajukan)" required min="0" onwheel="this.blur()" oninput="document.getElementById('dana_diajukan_preview').innerText = this.value !== '' ? (Number(this.value) === 0 ? 'Mode: Surat Izin Kegiatan Saja (Rp 0 — Tanpa Pencairan Bendahara)' : 'Terbilang: Rp ' + new Intl.NumberFormat('id-ID').format(this.value)) : ''" />
                            <p id="dana_diajukan_preview" class="text-xs text-indigo-600 mt-1 font-semibold">
                                {{ (float) old('dana_diajukan', $pengajuan->dana_diajukan) === 0.0 ? 'Mode: Surat Izin Kegiatan Saja (Rp 0 — Tanpa Pencairan Bendahara)' : 'Terbilang: Rp ' . number_format(old('dana_diajukan', $pengajuan->dana_diajukan), 0, ',', '.') }}
                            </p>
                            <p class="text-[11px] text-slate-500 mt-1" x-show="jenisPengajuan === 'kegiatan'">
                                💡 Isi <strong>0</strong> jika kegiatan hanya membutuhkan <strong>Surat Izin Kegiatan</strong> (tanpa pencairan dana kampus).
                            </p>
                            <x-input-error :messages="$errors->get('dana_diajukan')" class="mt-2" />
                        </div>

                        <!-- Tanggal Pengajuan -->
                        <div class="mb-4">
                            <x-input-label for="tanggal_pengajuan" :value="__('Tanggal Pengajuan Proposal')" />
                            <x-text-input id="tanggal_pengajuan" class="block mt-1 w-full" type="date" name="tanggal_pengajuan" :value="old('tanggal_pengajuan', \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->format('Y-m-d'))" required />
                            <x-input-error :messages="$errors->get('tanggal_pengajuan')" class="mt-2" />
                        </div>

                        <!-- File Proposal -->
                        <div class="mb-6">
                            <x-input-label for="file_proposal" :value="__('File Proposal Baru (PDF, maks 5MB)')" />
                            <p class="text-sm text-gray-500 mb-1">Kosongkan jika tidak ingin mengganti file proposal yang sudah ada.</p>
                            <input id="file_proposal" class="block mt-1 w-full border border-gray-300 rounded p-2" type="file" name="file_proposal" accept=".pdf" />
                            <x-input-error :messages="$errors->get('file_proposal')" class="mt-2" />
                            
                            <div class="mt-2 text-sm">
                                File saat ini: <a href="{{ route('dokumen.proposal', $pengajuan) }}" target="_blank" class="text-indigo-600 hover:underline">Lihat PDF</a>
                            </div>
                        </div>

                        <!-- Identifikasi Risiko & Rekomendasi Satgas PPKPT (Otomatis R1-R5) -->
                        <div class="mb-6">
                            @include('pengajuan.partials.satgas_risk_form', ['pengajuan' => $pengajuan])
                        </div>

                        <!-- Banner Info untuk Pengadaan Barang Murni -->
                        <div x-show="jenisPengajuan === 'pengadaan_barang'" x-transition style="display: none;" x-cloak
                             class="mb-6 p-4 bg-emerald-50/80 border border-emerald-200 rounded-xl text-emerald-950 flex items-start gap-3">
                            <span class="text-2xl shrink-0 mt-0.5">🚀</span>
                            <div class="space-y-1 text-xs">
                                <h4 class="font-bold text-sm text-emerald-900">Pengadaan Barang Murni (Tanpa Form Risiko Satgas)</h4>
                                <p class="text-emerald-800 leading-relaxed">
                                    Barang murni tanpa kegiatan fisik mahasiswa tidak memerlukan identifikasi risiko kegiatan Satgas PPKPT.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 mr-4" href="{{ route('pengajuan.show', $pengajuan) }}">
                                Batal
                            </a>
                            <x-primary-button>
                                {{ __('Simpan Perubahan') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>