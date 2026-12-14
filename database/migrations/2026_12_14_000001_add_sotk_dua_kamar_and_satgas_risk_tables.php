<?php

use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pulihkan role prodi & tambahkan role dekanat untuk SOTK Dua Kamar (HIMA -> Prodi -> Dekanat -> BKHM/WR3)
        foreach (['prodi', 'dekanat', 'satgas_ppks'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 2. Tambah kolom fakultas di tabel users untuk memetakan Prodi, Dekanat, dan HIMA
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'fakultas')) {
                $table->string('fakultas', 150)->nullable()->after('kode_prodi');
            }
        });

        // 3. Tambah kolom ringkasan risiko Satgas PPKPT, catatan Dekanat, dan surat izin standar pada tabel pengajuan
        Schema::table('pengajuan', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan', 'kategori_risiko')) {
                $table->string('kategori_risiko', 5)->nullable()->after('perlu_satgas_ppks'); // R1..R5
            }
            if (! Schema::hasColumn('pengajuan', 'skor_risiko')) {
                $table->unsignedSmallInteger('skor_risiko')->nullable()->after('kategori_risiko');
            }
            if (! Schema::hasColumn('pengajuan', 'status_risiko')) {
                $table->string('status_risiko', 30)->nullable()->after('skor_risiko'); // lolos, tahan_kelengkapan, revisi, ditangguhkan, diblokir
            }
            if (! Schema::hasColumn('pengajuan', 'butuh_izin_orang_tua')) {
                $table->boolean('butuh_izin_orang_tua')->default(false)->after('status_risiko');
            }
            if (! Schema::hasColumn('pengajuan', 'catatan_dekanat')) {
                $table->text('catatan_dekanat')->nullable()->after('catatan_prodi');
            }
            if (! Schema::hasColumn('pengajuan', 'verified_dekanat_at')) {
                $table->timestamp('verified_dekanat_at')->nullable()->after('verified_prodi_at');
            }
            if (! Schema::hasColumn('pengajuan', 'surat_izin_letter_id')) {
                $table->unsignedBigInteger('surat_izin_letter_id')->nullable()->after('program_kerja_id');
            }
        });

        // 4. Buat tabel penilaian risiko Satgas PPKPT (Matriks Kriteria & Klasifikasi Risiko R1-R5)
        if (! Schema::hasTable('satgas_risk_assessments')) {
            Schema::create('satgas_risk_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
                $table->string('versi_matriks', 20)->default('v1.1');
                $table->string('versi_form', 20)->default('1.0');

                // Data input A01-A18, W01-W15 (+ sesi), LOC01-LOC15 (+ multi-lokasi), P01-P16, D01-D14, transportasi, mitra, menginap
                $table->json('identitas_json')->nullable();
                $table->json('waktu_json')->nullable();
                $table->json('lokasi_json')->nullable();
                $table->json('peserta_json')->nullable();
                $table->json('pendamping_json')->nullable();
                $table->json('transportasi_json')->nullable();
                $table->json('mitra_json')->nullable();
                $table->json('menginap_json')->nullable();

                // Pilihan kode per 9 kelompok (J, T, L, F, PS, RK, TR, IN, E) + checklist larangan B01-B22
                $table->json('kode_j')->nullable();
                $table->json('kode_t')->nullable();
                $table->json('kode_l')->nullable();
                $table->json('kode_f')->nullable();
                $table->json('kode_ps')->nullable();
                $table->json('kode_rk')->nullable();
                $table->json('kode_tr')->nullable();
                $table->json('kode_in')->nullable();
                $table->json('kode_e')->nullable();
                $table->json('jawaban_b')->nullable();
                $table->text('uraian_j99')->nullable();
                $table->text('uraian_f99')->nullable();

                // Hasil kalkulasi mesin klasifikasi otomatis
                $table->json('skor_kelompok')->nullable();
                $table->unsignedSmallInteger('skor_total')->default(0);
                $table->string('kategori_skor', 5)->default('R1');
                $table->string('kategori_akhir', 5)->default('R1'); // R1..R5
                $table->string('status_kelayakan', 30)->default('lolos'); // lolos, tahan_kelengkapan, revisi, ditangguhkan, diblokir
                $table->json('pemicu_br')->nullable();
                $table->json('alasan_tahan')->nullable();
                $table->json('kontrol_status')->nullable();

                $table->boolean('perlu_satgas_review')->default(false);
                $table->boolean('perlu_notifikasi_satgas')->default(false);
                $table->boolean('diblokir_larangan')->default(false);
                $table->boolean('butuh_izin_orang_tua')->default(false);

                // Lampiran dokumen kondisional & pernyataan digital terautentikasi
                $table->json('dokumen_files')->nullable();
                $table->json('pernyataan_ketua_org')->nullable();
                $table->json('pernyataan_ketua_pelaksana')->nullable();

                // Hasil telaah & rekomendasi tertulis khusus Satgas PPKPT (I3)
                $table->string('satgas_hasil', 40)->nullable(); // direkomendasikan, direkomendasikan_dengan_syarat, tidak_direkomendasikan
                $table->text('satgas_catatan_syarat')->nullable();
                $table->json('satgas_mitigasi_checklist')->nullable();
                $table->text('satgas_berita_acara')->nullable();
                $table->string('satgas_nomor_rekomendasi', 100)->nullable();
                $table->string('satgas_masa_berlaku', 100)->nullable();
                $table->foreignId('satgas_penelaah_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('satgas_ditelaah_at')->nullable();

                $table->string('hash_substansi', 64)->nullable();
                $table->timestamps();

                $table->unique('pengajuan_id');
            });
        }

        // 5. Sinkronkan workflow states untuk SOTK Dua Kamar + Satgas PPKPT
        $states = [
            ['name' => 'draft', 'label' => 'Draft', 'order_num' => 1, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Ketua Ormawa / Seskab'],
            ['name' => 'prodi_review', 'label' => 'Verifikasi Kaprodi (Pembina HIMA)', 'order_num' => 2, 'pic_role' => 'Ketua Program Studi', 'pic_contact' => 'Kaprodi Terkait'],
            ['name' => 'dekanat_review', 'label' => 'Verifikasi Dekanat', 'order_num' => 3, 'pic_role' => 'Dekanat Fakultas', 'pic_contact' => 'Dekan / Wakil Dekan'],
            ['name' => 'submitted', 'label' => 'Diajukan ke BEM', 'order_num' => 4, 'pic_role' => 'Pengurus BEM', 'pic_contact' => 'Divisi Administrasi BEM'],
            ['name' => 'bem_approved', 'label' => 'Verifikasi BPM', 'order_num' => 5, 'pic_role' => 'Pengurus BPM', 'pic_contact' => 'Komisi Pengawasan BPM'],
            ['name' => 'ppks_review', 'label' => 'Telaah & Rekomendasi Satgas PPKPT', 'order_num' => 6, 'pic_role' => 'Satgas PPKPT ITG', 'pic_contact' => 'Satgas PPKPT ITG'],
            ['name' => 'bpm_approved', 'label' => 'Verifikasi / Mengetahui BKHM', 'order_num' => 7, 'pic_role' => 'BKHM', 'pic_contact' => 'Kepala BKHM'],
            ['name' => 'bkhm_approved', 'label' => 'Persetujuan / Mengetahui WR III', 'order_num' => 8, 'pic_role' => 'Wakil Rektor III', 'pic_contact' => 'Kantor WR III'],
            ['name' => 'wr3_approved', 'label' => 'Disetujui WR III', 'order_num' => 9, 'pic_role' => 'BKHM / Bendahara', 'pic_contact' => 'Bagian Keuangan'],
            ['name' => 'to_treasurer', 'label' => 'Diajukan ke Bendahara', 'order_num' => 10, 'pic_role' => 'Bendahara Kampus', 'pic_contact' => 'Bagian Keuangan/Bendahara'],
            ['name' => 'funds_disbursed', 'label' => 'Dana Cair', 'order_num' => 11, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Pelaksana Kegiatan'],
            ['name' => 'lpj_submitted', 'label' => 'LPJ Diajukan', 'order_num' => 12, 'pic_role' => 'BKHM', 'pic_contact' => 'Kepala BKHM'],
            ['name' => 'lpj_wr3_review', 'label' => 'Verifikasi LPJ WR3', 'order_num' => 13, 'pic_role' => 'Wakil Rektor III', 'pic_contact' => 'Kantor WR III'],
            ['name' => 'completed', 'label' => 'Selesai', 'order_num' => 14, 'pic_role' => 'Sistem / Arsip', 'pic_contact' => 'Arsip Digital SKIN'],
            ['name' => 'cancelled', 'label' => 'Dibatalkan Pengaju', 'order_num' => 98, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Dibatalkan oleh Pengaju'],
            ['name' => 'rejected', 'label' => 'Ditolak', 'order_num' => 99, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Lihat Catatan Kendala'],
        ];

        foreach ($states as $state) {
            WorkflowState::updateOrCreate(['name' => $state['name']], $state);
        }

        // 6. Tambahkan transisi untuk jalur HIMA (SOTK Dua Kamar) & Satgas
        $transitions = [
            // HIMA: draft -> prodi_review
            ['from' => 'draft', 'to' => 'prodi_review', 'label' => 'Ajukan ke Prodi', 'role' => 'ormawa'],

            // Prodi
            ['from' => 'prodi_review', 'to' => 'dekanat_review', 'label' => 'Setujui & Teruskan ke Dekanat', 'role' => 'prodi'],
            ['from' => 'prodi_review', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'prodi'],
            ['from' => 'prodi_review', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'prodi'],

            // Dekanat -> Satgas PPKPT (R3/R4) atau langsung ke BKHM & WR3 Mengetahui (R1/R2)
            ['from' => 'dekanat_review', 'to' => 'ppks_review', 'label' => 'Setujui (Teruskan ke Satgas PPKPT)', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'bpm_approved', 'label' => 'Setujui (Teruskan ke BKHM & WR3)', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'dekanat'],
        ];

        foreach ($transitions as $t) {
            $from = WorkflowState::where('name', $t['from'])->first();
            $to = WorkflowState::where('name', $t['to'])->first();
            if ($from && $to) {
                WorkflowTransition::firstOrCreate([
                    'from_state_id' => $from->id,
                    'to_state_id' => $to->id,
                    'action_label' => $t['label'],
                    'required_role' => $t['role'],
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('satgas_risk_assessments');

        Schema::table('pengajuan', function (Blueprint $table) {
            $cols = array_filter([
                'kategori_risiko',
                'skor_risiko',
                'status_risiko',
                'butuh_izin_orang_tua',
                'catatan_dekanat',
                'verified_dekanat_at',
                'surat_izin_letter_id',
            ], fn ($c) => Schema::hasColumn('pengajuan', $c));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'fakultas')) {
                $table->dropColumn('fakultas');
            }
        });
    }
};
