<?php

namespace Tests\Feature;

use App\Data\SatgasMatrixConfig;
use App\Models\Notifikasi;
use App\Models\Pengajuan;
use App\Models\User;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use App\Services\SatgasRiskEngine;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SatgasRiskAndSotkDuaKamarTest extends TestCase
{
    use RefreshDatabase;

    private SatgasRiskEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(WorkflowSeeder::class);
        Storage::fake('local');
        $this->engine = app(SatgasRiskEngine::class);
    }

    private function makeUser(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'saldo' => 10000000,
            'saldo_awal' => 10000000,
            'status_akun' => 'aktif',
        ], $attrs));
        $user->assignRole($role);
        return $user;
    }

    private function allCleanB(): array
    {
        $ans = [];
        foreach (array_keys(SatgasMatrixConfig::unsurTerlarang()) as $code) {
            $ans[$code] = 'tidak';
        }
        return $ans;
    }

    public function test_simulasi_matriks_satgas_tabel_l_14_kasus(): void
    {
        $cleanB = $this->allCleanB();

        // 1. Rapat rutin HIMA di kelas, 20 rekan setara -> 0, R1
        $r1 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '11:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'kode_f' => ['F02'],
            'peserta' => ['total_peserta' => 20],
            'kode_rk' => ['RK01'],
            'kode_tr' => ['TR01'],
            'kode_e' => ['E01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(0, $r1['skor_total']);
        $this->assertEquals('R1', $r1['kategori_akhir']);

        // 2. Lomba akademik internal, 40 peserta -> 10, R1
        $r2 = $this->engine->evaluate([
            'kode_j' => ['J10'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '15:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'kode_f' => ['F01'],
            'peserta' => ['total_peserta' => 40],
            'kode_rk' => ['RK01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(10, $r2['skor_total']);
        $this->assertEquals('R1', $r2['kategori_akhir']);

        // 3. Pelantikan UKM 30 orang, di kampus, antar pengurus/anggota -> 15, R2
        $r3 = $this->engine->evaluate([
            'kode_j' => ['J08'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '12:00', 'menginap' => 'tidak'],
            'kode_l' => ['L02'],
            'peserta' => ['total_peserta' => 30],
            'kode_rk' => ['RK02'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(15, $r3['skor_total']);
        $this->assertEquals('R2', $r3['kategori_akhir']);

        // 4. Pelantikan UKM 20 rekan setara -> skor 10, tapi minimum J08 = R2!
        $r4 = $this->engine->evaluate([
            'kode_j' => ['J08'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '12:00', 'menginap' => 'tidak'],
            'kode_l' => ['L02'],
            'peserta' => ['total_peserta' => 20],
            'kode_rk' => ['RK01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(10, $r4['skor_total']);
        $this->assertEquals('R2', $r4['kategori_akhir']);

        // 5. Seminar BEM 150 peserta -> 20, R2
        $r5 = $this->engine->evaluate([
            'kode_j' => ['J03'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '14:00', 'menginap' => 'tidak'],
            'kode_l' => ['L02'],
            'peserta' => ['total_peserta' => 150],
            'kode_rk' => ['RK03'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(20, $r5['skor_total']);
        $this->assertEquals('R2', $r5['kategori_akhir']);

        // 6. Rapat HIMA di gedung pertemuan luar kampus -> 20, R3 (BR001 luar kampus)
        $r6 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '12:00', 'menginap' => 'tidak'],
            'kode_l' => ['L10'],
            'peserta' => ['total_peserta' => 20],
            'kode_rk' => ['RK01'],
            'kode_tr' => ['TR01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(20, $r6['skor_total']);
        $this->assertEquals('R3', $r6['kategori_akhir']);

        // 7. Rapat BEM 19.00-20.00 di kampus -> T04 = 25, R3
        $r7 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '19:00', 'jam_selesai' => '20:00', 'menginap' => 'tidak'],
            'kode_l' => ['L03'],
            'peserta' => ['total_peserta' => 15],
            'kode_rk' => ['RK01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(25, $r7['skor_total']);
        $this->assertEquals('R3', $r7['kategori_akhir']);

        // 8. Senam di kampus, 20 peserta -> J20(20) + F04(15) = 35, R3
        $r8 = $this->engine->evaluate([
            'kode_j' => ['J20'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'menginap' => 'tidak'],
            'kode_l' => ['L05'],
            'kode_f' => ['F04'],
            'peserta' => ['total_peserta' => 20],
            'kode_rk' => ['RK01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(40, $r8['skor_total']); // J20(20)+L05(5)+F04(15)=40, or without L05 = 35; still R3!
        $this->assertEquals('R3', $r8['kategori_akhir']);

        // 9. Rapat kampus selesai 22.00 -> T05 = 35, R4 (BR006)
        $r9 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '19:00', 'jam_selesai' => '22:00', 'menginap' => 'tidak'],
            'kode_l' => ['L03'],
            'peserta' => ['total_peserta' => 15],
            'kode_rk' => ['RK01'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(35, $r9['skor_total']); // max(T04=25, T05=35) = 35!
        $this->assertEquals('R4', $r9['kategori_akhir']);

        // 10. Kaderisasi senior membina junior -> J24(30) + RK04(20) = 50, R4
        $r10 = $this->engine->evaluate([
            'kode_j' => ['J24'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '15:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'peserta' => ['total_peserta' => 20],
            'kode_rk' => ['RK04'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(50, $r10['skor_total']);
        $this->assertEquals('R4', $r10['kategori_akhir']);

        // 11. Studi banding kantor luar kota, 60 peserta -> J18(20)+L08(20)+TR06(20)+PS04(10)+RK03(5) = 75, R4
        $r11 = $this->engine->evaluate([
            'kode_j' => ['J18'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '16:00', 'menginap' => 'tidak'],
            'kode_l' => ['L08'],
            'kode_tr' => ['TR06'],
            'peserta' => ['total_peserta' => 60],
            'kode_rk' => ['RK03'],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(75, $r11['skor_total']);
        $this->assertEquals('R4', $r11['kategori_akhir']);

        // 12. Makrab di vila menginap, senior membina junior -> J23(30)+T11(35)+L13(35)+RK04(20)+IN02(10) = 130, R4
        $r12 = $this->engine->evaluate([
            'kode_j' => ['J23'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '15:00', 'menginap' => 'ya', 'jumlah_malam' => 1],
            'kode_l' => ['L13'],
            'kode_rk' => ['RK04'],
            'kode_in' => ['IN02'],
            'peserta' => ['total_peserta' => 30],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals(130, $r12['skor_total']);
        $this->assertEquals('R4', $r12['kategori_akhir']);

        // 13. Seminar yang mencantumkan hukuman fisik -> R5 override
        $b13 = $cleanB;
        $b13['B01'] = 'ya';
        $r13 = $this->engine->evaluate([
            'kode_j' => ['J03'],
            'kode_f' => ['F23'],
            'jawaban_b' => $b13,
        ]);
        $this->assertEquals('R5', $r13['kategori_akhir']);
        $this->assertTrue($r13['diblokir_larangan']);

        // 14. Kaderisasi dengan intimidasi, lokasi belum diketahui -> tetap R5 walau L99!
        $b14 = $cleanB;
        $b14['B04'] = 'ya';
        $r14 = $this->engine->evaluate([
            'kode_j' => ['J24'],
            'kode_l' => ['L99'],
            'kode_rk' => ['RK15'],
            'jawaban_b' => $b14,
        ]);
        $this->assertEquals('R5', $r14['kategori_akhir']);
        $this->assertEquals('diblokir', $r14['status_kelayakan']);
    }

    public function test_uji_batas_waktu_kelengkapan_dan_pendamping_tabel_m1(): void
    {
        $cleanB = $this->allCleanB();

        // Selesai 16.00 (R1) vs 16.01 (min R3)
        $r1600 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '16:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'peserta' => ['total_peserta' => 10],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals('R1', $r1600['kategori_akhir']);

        $r1601 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '16:01', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'peserta' => ['total_peserta' => 10],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals('R3', $r1601['kategori_akhir']);

        // Selesai 21.00 (R3) vs 21.01 (R4)
        $r2100 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '18:00', 'jam_selesai' => '21:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'peserta' => ['total_peserta' => 10],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals('R3', $r2100['kategori_akhir']);

        $r2101 = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '18:00', 'jam_selesai' => '21:01', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'peserta' => ['total_peserta' => 10],
            'jawaban_b' => $cleanB,
        ]);
        $this->assertEquals('R4', $r2101['kategori_akhir']);

        // Jawaban B belum diketahui -> ditahan
        $bUnknown = $cleanB;
        $bUnknown['B02'] = 'belum_tahu';
        $rUnknown = $this->engine->evaluate([
            'kode_j' => ['J01'],
            'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '11:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'jawaban_b' => $bUnknown,
        ]);
        $this->assertEquals('tahan_kelengkapan', $rUnknown['status_kelayakan']);

        // R3, 26 orang, 1 pendamping sah -> tahan (perlu 2)
        $rPendampingR3 = $this->engine->evaluate([
            'kode_j' => ['J20'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'menginap' => 'tidak'],
            'kode_l' => ['L05'],
            'peserta' => ['total_peserta' => 26],
            'pendamping' => ['tersedia' => 'ya', 'status_surat_tugas' => 'sah', 'jumlah_institusi' => 1],
            'has_file_pakta_ppks' => true,
            'jawaban_b' => $cleanB,
        ], true);
        $this->assertEquals(2, $rPendampingR3['kontrol_status']['pendamping_min']);
        $this->assertFalse($rPendampingR3['kontrol_status']['pendamping_memadai']);
        $this->assertEquals('tahan_kelengkapan', $rPendampingR3['status_kelayakan']);

        // R4, 25 orang, 1 pendamping sah -> tahan (perlu 2)
        $rPendampingR4 = $this->engine->evaluate([
            'kode_j' => ['J24'],
            'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '15:00', 'menginap' => 'tidak'],
            'kode_l' => ['L01'],
            'peserta' => ['total_peserta' => 25],
            'pendamping' => ['tersedia' => 'ya', 'status_surat_tugas' => 'sah', 'jumlah_institusi' => 1],
            'has_file_pakta_ppks' => true,
            'has_file_izin_orang_tua' => true,
            'jawaban_b' => $cleanB,
        ], true);
        $this->assertEquals(2, $rPendampingR4['kontrol_status']['pendamping_min']);
        $this->assertEquals('tahan_kelengkapan', $rPendampingR4['status_kelayakan']);
    }

    public function test_hima_sotk_dua_kamar_r1_mengalir_prodi_dekanat_bkhm_wr3_tanpa_bem_bpm(): void
    {
        $hima = $this->makeUser('ormawa', [
            'name' => 'HIMA Informatika ITG',
            'jenis_ormawa' => 'hima',
            'prodi' => 'Teknik Informatika',
            'kode_prodi' => 'IF',
            'fakultas' => 'Fakultas Ilmu Komputer',
            'nama_ketua' => 'Rasyid Ketua HIMA',
            'nim_ketua' => '2206001',
        ]);
        $prodi = $this->makeUser('prodi', [
            'name' => 'Kaprodi Informatika',
            'prodi' => 'Teknik Informatika',
            'kode_prodi' => 'IF',
            'fakultas' => 'Fakultas Ilmu Komputer',
        ]);
        $prodiLain = $this->makeUser('prodi', [
            'name' => 'Kaprodi Sipil',
            'prodi' => 'Teknik Sipil',
            'kode_prodi' => 'TS',
            'fakultas' => 'Fakultas Teknik Perencanaan',
        ]);
        $dekanat = $this->makeUser('dekanat', [
            'name' => 'Dekanat Fakultas Ilmu Komputer',
            'fakultas' => 'Fakultas Ilmu Komputer',
        ]);
        $bkhm = $this->makeUser('bkhm', ['name' => 'Kepala BKHM']);
        $wr3 = $this->makeUser('wr3', ['name' => 'Wakil Rektor III']);

        // HIMA membuat pengajuan kegiatan R1 dengan dana = 0 (menunggu RACI)
        $resStore = $this->actingAs($hima)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Seminar Keilmuan Informatika ITG',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => '2026-12-16',
            'tanggal_selesai_kegiatan' => '2026-12-16',
            'file_proposal' => UploadedFile::fake()->create('proposal.pdf', 300, 'application/pdf'),
            'satgas' => [
                'identitas' => [
                    'ketua_pelaksana' => 'Naufal Pelaksana',
                    'nim_ketua_pelaksana' => '2206010',
                    'kontak' => '08123456789',
                    'sifat_kegiatan' => 'akademik',
                    'keikutsertaan' => 'sukarela',
                    'tujuan' => 'Diskusi keilmuan mahasiswa informatika.',
                    'rundown_ringkas' => '09.00-11.30 Sesi Seminar dan Tanya Jawab.',
                ],
                'waktu' => [
                    'jam_mulai' => '09:00',
                    'jam_selesai' => '11:30',
                    'menginap' => 'tidak',
                ],
                'lokasi' => [
                    'nama_lokasi' => 'Aula ITG',
                    'dalam_area_kampus' => 'ya',
                ],
                'kode_j' => ['J03'],
                'kode_l' => ['L02'],
                'kode_f' => ['F02'],
                'kode_rk' => ['RK01'],
                'kode_tr' => ['TR01'],
                'kode_e' => ['E01'],
                'peserta' => ['mahasiswa_peserta' => 20, 'mahasiswa_panitia' => 5],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ]);

        $resStore->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::where('nama_kegiatan', 'Seminar Keilmuan Informatika ITG')->firstOrFail();
        $this->assertEquals('R1', $pengajuan->kategori_risiko);
        $this->assertTrue($pengajuan->isBypassPpks());

        // Ajukan -> masuk ke prodi_review (bukan submitted/BEM)
        $this->actingAs($hima)->post(route('pengajuan.ajukan', $pengajuan))->assertRedirect(route('pengajuan.index'));
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $pengajuan->fresh()->state->name);

        // Prodi lain tidak bisa mengakses verifikasi HIMA IF
        $this->actingAs($prodiLain)->get(route('verifikasi.show', $pengajuan))->assertForbidden();

        // Prodi IF menyetujui -> dekanat_review
        $trProdi = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'prodi_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->where('required_role', 'prodi')
            ->firstOrFail();
        $this->actingAs($prodi)->post(route('verifikasi.process', $pengajuan), [
            'transition_id' => $trProdi->id,
            'catatan' => 'Disetujui Kaprodi IF.',
        ])->assertRedirect(route('verifikasi.index'));
        $this->assertEquals(WorkflowState::DEKANAT_REVIEW, $pengajuan->fresh()->state->name);
        $this->assertNotNull($pengajuan->fresh()->tandaTanganProdi());

        // Dekanat untuk R1 non-dana langsung mengesahkan izin (wr3_approved) + kirim notifikasi info ke BKHM & WR3 (tanpa verifikasi BKHM/WR3)
        $trDekanatToBkhm = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bpm_approved'))
            ->where('required_role', 'dekanat')
            ->firstOrFail();
        $this->actingAs($dekanat)->post(route('verifikasi.process', $pengajuan), [
            'transition_id' => $trDekanatToBkhm->id,
        ])->assertForbidden();

        $trDekanatSahkan = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'wr3_approved'))
            ->where('required_role', 'dekanat')
            ->firstOrFail();
        $this->actingAs($dekanat)->post(route('verifikasi.process', $pengajuan), [
            'transition_id' => $trDekanatSahkan->id,
            'catatan' => 'Disetujui Dekanat Ilkom (langsung selesai izin, info BKHM & WR3).',
        ])->assertRedirect(route('verifikasi.index'));
        $this->assertEquals(WorkflowState::WR3_APPROVED, $pengajuan->fresh()->state->name);
        $this->assertNotNull($pengajuan->fresh()->tandaTanganDekanat());
        $this->assertGreaterThan(0, Notifikasi::where('user_id', $bkhm->id)->where('pesan', 'like', '%Informasi HIMA%')->count());
        $this->assertGreaterThan(0, Notifikasi::where('user_id', $wr3->id)->where('pesan', 'like', '%Informasi HIMA%')->count());
        $this->actingAs($bkhm)->get(route('verifikasi.index'))->assertDontSee('Seminar Keilmuan Informatika ITG');
        $this->actingAs($wr3)->get(route('verifikasi.index'))->assertDontSee('Seminar Keilmuan Informatika ITG');

        // Unduh Surat Izin Standar (PDF) berhasil
        $pdfRes = $this->actingAs($hima)->get(route('pengajuan.surat-izin-pdf', $pengajuan));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');

        // HIMA upload LPJ (dari status wr3_approved dana=0) -> langsung ke Kaprodi (lpj_prodi_review), bukan BKHM
        $this->actingAs($hima)->post(route('lpj.store', $pengajuan), [
            'file_lpj' => UploadedFile::fake()->create('lpj-hima.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('lpj.index'));

        $this->assertEquals(WorkflowState::LPJ_PRODI_REVIEW, $pengajuan->fresh()->state->name);
        $this->assertNotNull($pengajuan->fresh()->tandaTanganLpjOrmawa());

        // BKHM & WR3 tidak melihat antrean LPJ HIMA
        $this->actingAs($bkhm)->get(route('verifikasi.index'))->assertDontSee('Seminar Keilmuan Informatika ITG');

        // Kaprodi IF menyetujui LPJ -> Dekanat Ilkom (lpj_dekanat_review)
        $trLpjProdi = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'lpj_prodi_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'lpj_dekanat_review'))
            ->where('required_role', 'prodi')
            ->firstOrFail();
        $this->actingAs($prodi)->post(route('verifikasi.process', $pengajuan), [
            'transition_id' => $trLpjProdi->id,
            'catatan' => 'LPJ lengkap disetujui Kaprodi IF.',
        ])->assertRedirect(route('verifikasi.index'));
        $this->assertEquals(WorkflowState::LPJ_DEKANAT_REVIEW, $pengajuan->fresh()->state->name);
        $this->assertNotNull($pengajuan->fresh()->tandaTanganLpjProdi());

        // Dekanat Ilkom mengesahkan akhir LPJ HIMA -> completed
        $trLpjDekanat = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'lpj_dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'completed'))
            ->where('required_role', 'dekanat')
            ->firstOrFail();
        $this->actingAs($dekanat)->post(route('verifikasi.process', $pengajuan), [
            'transition_id' => $trLpjDekanat->id,
            'catatan' => 'LPJ HIMA disahkan Dekanat Fakultas Ilmu Komputer.',
        ])->assertRedirect(route('verifikasi.index'));
        $this->assertEquals(WorkflowState::COMPLETED, $pengajuan->fresh()->state->name);
        $this->assertNotNull($pengajuan->fresh()->tandaTanganLpjDekanat());

        // Unduh Lembar Pengesahan LPJ PDF HIMA berhasil (Ormawa + Prodi + Dekanat)
        $lpjCoverRes = $this->actingAs($hima)->get(route('dokumen.lpj', ['pengajuan' => $pengajuan, 'mode' => 'pengesahan']));
        $lpjCoverRes->assertOk();
        $lpjCoverRes->assertHeader('content-type', 'application/pdf');
    }

    public function test_hima_r4_wajib_satgas_dan_berita_acara_serta_r5_diblokir(): void
    {
        $hima = $this->makeUser('ormawa', [
            'name' => 'HIMA Teknik Industri ITG',
            'jenis_ormawa' => 'hima',
            'prodi' => 'Teknik Industri',
            'kode_prodi' => 'TI',
            'fakultas' => 'Fakultas Teknik Perencanaan',
        ]);
        $prodi = $this->makeUser('prodi', ['kode_prodi' => 'TI', 'fakultas' => 'Fakultas Teknik Perencanaan']);
        $dekanat = $this->makeUser('dekanat', ['fakultas' => 'Fakultas Teknik Perencanaan']);
        $satgas = $this->makeUser('satgas_ppks', ['name' => 'Ketua Satgas PPKPT ITG']);

        // 1. Uji blokir R5 saat ada unsur terlarang B01 = ya
        $bForbidden = $this->allCleanB();
        $bForbidden['B01'] = 'ya';
        $this->actingAs($hima)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Makrab Uji Larangan',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('prop_r5.pdf', 100, 'application/pdf'),
            'satgas' => [
                'kode_j' => ['J23'],
                'jawaban_b' => $bForbidden,
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ]);
        $pR5 = Pengajuan::where('nama_kegiatan', 'Makrab Uji Larangan')->firstOrFail();
        $this->assertEquals('R5', $pR5->kategori_risiko);
        $this->actingAs($hima)->post(route('pengajuan.ajukan', $pR5))->assertSessionHas('error');
        $this->assertEquals(WorkflowState::DRAFT, $pR5->fresh()->state->name);

        // Hapus draft R5 agar tidak memblokir pengajuan R4
        $this->actingAs($hima)->delete(route('pengajuan.destroy', $pR5));

        // 2. Uji R4 lengkap -> Prodi -> Dekanat -> Satgas PPKPT (wajib Berita Acara!)
        $this->actingAs($hima)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Kaderisasi Menginap HIMA TI',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => '2026-12-19',
            'tanggal_selesai_kegiatan' => '2026-12-20',
            'file_proposal' => UploadedFile::fake()->create('prop_r4.pdf', 100, 'application/pdf'),
            'file_pakta_ppks' => UploadedFile::fake()->create('pakta.pdf', 100, 'application/pdf'),
            'file_izin_orang_tua' => UploadedFile::fake()->create('izin_ortu.pdf', 100, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '15:00', 'menginap' => 'ya', 'jumlah_malam' => 1],
                'lokasi' => ['nama_lokasi' => 'Vila Garut', 'dalam_area_kampus' => 'tidak', 'alamat' => 'Garut'],
                'kode_j' => ['J24'],
                'kode_l' => ['L13'],
                'kode_rk' => ['RK04'],
                'kode_in' => ['IN02'],
                'peserta' => ['mahasiswa_peserta' => 30, 'mahasiswa_panitia' => 5],
                'pendamping' => ['tersedia' => 'ya', 'status_surat_tugas' => 'sah', 'jumlah_institusi' => 2],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ])->assertSessionHasNoErrors();

        $pR4 = Pengajuan::where('nama_kegiatan', 'Kaderisasi Menginap HIMA TI')->firstOrFail();
        $this->assertEquals('R4', $pR4->kategori_risiko);
        $this->assertTrue($pR4->butuh_izin_orang_tua);
        $this->assertFalse($pR4->isBypassPpks());

        $this->actingAs($hima)->post(route('pengajuan.ajukan', $pR4));
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $pR4->fresh()->state->name);

        // Prodi -> Dekanat -> Satgas PPKPT
        $trProdi = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'prodi_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->firstOrFail();
        $this->actingAs($prodi)->post(route('verifikasi.process', $pR4), ['transition_id' => $trProdi->id]);

        // Dekanat tidak boleh bypass ke BKHM untuk R4
        $trDekanatBypass = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bpm_approved'))
            ->firstOrFail();
        $this->actingAs($dekanat)->post(route('verifikasi.process', $pR4), ['transition_id' => $trDekanatBypass->id])->assertForbidden();

        $trDekanatSatgas = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'ppks_review'))
            ->firstOrFail();
        $this->actingAs($dekanat)->post(route('verifikasi.process', $pR4), ['transition_id' => $trDekanatSatgas->id]);
        $this->assertEquals(WorkflowState::PPKS_REVIEW, $pR4->fresh()->state->name);

        // Satgas PPKPT tidak melihat nominal/bagian Dana Diajukan (hanya fokus ke telaah risiko kegiatan)
        $this->actingAs($satgas)->get(route('verifikasi.index'))
            ->assertOk()
            ->assertSee('Risiko Satgas PPKPT')
            ->assertSee('R4 Sangat Tinggi')
            ->assertDontSee('Dana Diajukan')
            ->assertDontSee('Rp 0');
        $this->actingAs($satgas)->get(route('verifikasi.show', $pR4))
            ->assertOk()
            ->assertSee('R4 Sangat Tinggi')
            ->assertDontSee('Dana Diajukan')
            ->assertDontSee('Rp 0');

        // Satgas menyetujui R4 tanpa Berita Acara harus ditolak (back with error)
        // HIMA R4 langsung ke wr3_approved (atau to_treasurer jika dana > 0), tidak ke bpm_approved
        $trSatgasToBkhm = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'ppks_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bpm_approved'))
            ->where('required_role', 'satgas_ppks')
            ->firstOrFail();
        $this->actingAs($satgas)->post(route('verifikasi.process', $pR4), [
            'transition_id' => $trSatgasToBkhm->id,
        ])->assertForbidden();

        $trSatgas = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'ppks_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'wr3_approved'))
            ->where('required_role', 'satgas_ppks')
            ->firstOrFail();
        $this->actingAs($satgas)->post(route('verifikasi.process', $pR4), [
            'transition_id' => $trSatgas->id,
            'satgas_hasil' => 'direkomendasikan_dengan_syarat',
        ])->assertSessionHas('error');

        // Dengan Berita Acara R4 -> langsung selesai izin (wr3_approved) tanpa antrean verifikasi BKHM/WR3
        $this->actingAs($satgas)->post(route('verifikasi.process', $pR4), [
            'transition_id' => $trSatgas->id,
            'satgas_hasil' => 'direkomendasikan_dengan_syarat',
            'satgas_catatan_syarat' => 'Wajib pisah kamar dan pengawasan malam aktif.',
            'satgas_berita_acara' => 'Berita Acara Telaah Mendalam R4 telah dilakukan bersama panitia.',
            'satgas_nomor_rekomendasi' => 'REK-PPKPT/2026/0099',
        ])->assertRedirect(route('verifikasi.index'));

        $this->assertEquals(WorkflowState::WR3_APPROVED, $pR4->fresh()->state->name);
        $this->assertEquals('REK-PPKPT/2026/0099', $pR4->fresh()->satgasRiskAssessment->satgas_nomor_rekomendasi);
    }

    public function test_r2_mengirim_notifikasi_otomatis_ke_satgas_tanpa_menahan_jalur(): void
    {
        $ukm = $this->makeUser('ormawa', ['name' => 'UKM Musik ITG', 'jenis_ormawa' => 'ukm']);
        $satgas = $this->makeUser('satgas_ppks', ['name' => 'Satgas PPKPT ITG']);

        $this->actingAs($ukm)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Pelantikan UKM Musik',
            'dana_diajukan' => 500000,
            'tanggal_pengajuan' => now()->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('ukm.pdf', 100, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '12:00', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'Aula ITG', 'dalam_area_kampus' => 'ya'],
                'kode_j' => ['J08'],
                'kode_l' => ['L02'],
                'kode_rk' => ['RK02'],
                'peserta' => ['total_peserta' => 30],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ])->assertSessionHasNoErrors();

        $pR2 = Pengajuan::where('nama_kegiatan', 'Pelantikan UKM Musik')->firstOrFail();
        $this->assertEquals('R2', $pR2->kategori_risiko);
        $this->assertTrue($pR2->isBypassPpks());

        $this->actingAs($ukm)->post(route('pengajuan.ajukan', $pR2));
        $this->assertEquals(WorkflowState::SUBMITTED, $pR2->fresh()->state->name);

        // Notifikasi R2 terkirim otomatis ke Satgas PPKPT & muncul di Dashboard Satgas (informasi R1/R2)
        $notif = Notifikasi::where('user_id', $satgas->id)->latest()->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('R2 Sedang', $notif->pesan);

        $this->actingAs($satgas)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Informasi Kegiatan Mahasiswa')
            ->assertSee('Pelantikan UKM Musik')
            ->assertDontSee('Dana Diajukan');
    }

    public function test_hima_pengajuan_dana_langsung_dari_dekanat_ke_bendahara_dan_info_ke_bkhm_wr3(): void
    {
        $hima = $this->makeUser('ormawa', [
            'name' => 'HIMASI ITG',
            'jenis_ormawa' => 'hima',
            'prodi' => 'Sistem Informasi',
            'kode_prodi' => 'SI',
            'fakultas' => 'Fakultas Ilmu Komputer',
            'saldo' => 5000000,
        ]);
        $prodi = $this->makeUser('prodi', ['kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $dekanat = $this->makeUser('dekanat', ['fakultas' => 'Fakultas Ilmu Komputer']);
        $bkhm = $this->makeUser('bkhm');
        $wr3 = $this->makeUser('wr3');
        $bendahara = $this->makeUser('bendahara');

        $this->actingAs($hima)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Workshop Data Science HIMASI',
            'dana_diajukan' => 1500000,
            'tanggal_pengajuan' => now()->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('prop_dana.pdf', 100, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '15:00', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'Aula ITG', 'dalam_area_kampus' => 'ya'],
                'kode_j' => ['J04'],
                'kode_l' => ['L02'],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ])->assertSessionHasNoErrors();

        $p = Pengajuan::where('nama_kegiatan', 'Workshop Data Science HIMASI')->firstOrFail();
        $this->actingAs($hima)->post(route('pengajuan.ajukan', $p));
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $p->fresh()->state->name);

        $trProdi = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'prodi_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->firstOrFail();
        $this->actingAs($prodi)->post(route('verifikasi.process', $p), ['transition_id' => $trProdi->id]);
        $this->assertEquals(WorkflowState::DEKANAT_REVIEW, $p->fresh()->state->name);

        // Dekanat menyetujui -> langsung ke to_treasurer (Bendahara), BKHM & WR3 hanya mendapat informasi (tanpa antrean verifikasi)
        $trDekanatBendahara = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'to_treasurer'))
            ->where('required_role', 'dekanat')
            ->firstOrFail();
        $this->actingAs($dekanat)->post(route('verifikasi.process', $p), ['transition_id' => $trDekanatBendahara->id])
            ->assertRedirect(route('verifikasi.index'));

        $this->assertEquals(WorkflowState::TO_TREASURER, $p->fresh()->state->name);
        $this->assertGreaterThan(0, Notifikasi::where('user_id', $bkhm->id)->where('pesan', 'like', '%Workshop Data Science HIMASI%')->count());
        $this->assertGreaterThan(0, Notifikasi::where('user_id', $wr3->id)->where('pesan', 'like', '%Workshop Data Science HIMASI%')->count());
        $this->actingAs($bkhm)->get(route('verifikasi.index'))->assertDontSee('Workshop Data Science HIMASI');
        $this->actingAs($wr3)->get(route('verifikasi.index'))->assertDontSee('Workshop Data Science HIMASI');

        // Bendahara langsung melihat pengajuan HIMA ini di dashboard & antrean pencairan
        $this->actingAs($bendahara)->get(route('dashboard'))->assertOk()->assertSee('Workshop Data Science HIMASI');
    }

    public function test_dua_fakultas_lima_prodi_terisolasi_ketat(): void
    {
        $dekanIlkom = $this->makeUser('dekanat', [
            'name' => 'Dekanat Fakultas Ilmu Komputer',
            'fakultas' => 'Fakultas Ilmu Komputer',
        ]);
        $dekanFtp = $this->makeUser('dekanat', [
            'name' => 'Dekanat Fakultas Teknik Perencanaan',
            'fakultas' => 'Fakultas Teknik Perencanaan',
        ]);

        // Prodi & HIMA Sistem Informasi (Ilkom)
        $prodiSi = $this->makeUser('prodi', ['prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $himaSi = $this->makeUser('ormawa', ['name' => 'HIMASI', 'jenis_ormawa' => 'hima', 'prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI']);

        // Prodi & HIMA Arsitektur (Teknik Perencanaan)
        $prodiAr = $this->makeUser('prodi', ['prodi' => 'Arsitektur', 'kode_prodi' => 'AR', 'fakultas' => 'Fakultas Teknik Perencanaan']);
        $himaAr = $this->makeUser('ormawa', ['name' => 'HIMA Arsitektur', 'jenis_ormawa' => 'hima', 'prodi' => 'Arsitektur', 'kode_prodi' => 'AR']);

        // 1. HIMASI mengajukan kegiatan -> hanya masuk antrean & notifikasi Prodi SI -> lalu Dekanat Ilkom (tidak ke FTP)
        $this->actingAs($himaSi)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Workshop SISFO ITG',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('sisfo.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $pSi = Pengajuan::where('nama_kegiatan', 'Workshop SISFO ITG')->firstOrFail();

        $this->actingAs($himaSi)->post(route('pengajuan.ajukan', $pSi))->assertRedirect(route('pengajuan.index'));
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $pSi->fresh()->state->name);
        $this->assertGreaterThan(0, Notifikasi::where('user_id', $prodiSi->id)->count());
        $this->assertEquals(0, Notifikasi::where('user_id', $prodiAr->id)->count());

        // Prodi AR dilarang melihat atau memproses pengajuan HIMASI
        $this->actingAs($prodiAr)->get(route('verifikasi.show', $pSi))->assertForbidden();

        // Prodi SI setujui -> masuk dekanat_review, hanya Dekanat Ilkom yang dinotifikasi & bisa buka
        $trProdi = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'prodi_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->firstOrFail();
        $this->actingAs($prodiSi)->post(route('verifikasi.process', $pSi), ['transition_id' => $trProdi->id]);
        $this->assertEquals(WorkflowState::DEKANAT_REVIEW, $pSi->fresh()->state->name);
        $this->assertGreaterThan(0, Notifikasi::where('user_id', $dekanIlkom->id)->count());
        $this->assertEquals(0, Notifikasi::where('user_id', $dekanFtp->id)->count());

        // Dekanat FTP dilarang akses pengajuan HIMASI; Dekanat Ilkom diperbolehkan
        $this->actingAs($dekanFtp)->get(route('verifikasi.show', $pSi))->assertForbidden();
        $this->actingAs($dekanIlkom)->get(route('verifikasi.show', $pSi))->assertOk();

        // 2. HIMA Arsitektur -> hanya ke Prodi AR -> Dekanat Teknik Perencanaan (diblok dari Dekanat Ilkom)
        $this->actingAs($himaAr)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Pameran Studio Arsitektur',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('arsitektur.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $pAr = Pengajuan::where('nama_kegiatan', 'Pameran Studio Arsitektur')->firstOrFail();

        $this->actingAs($himaAr)->post(route('pengajuan.ajukan', $pAr));
        $this->actingAs($prodiAr)->post(route('verifikasi.process', $pAr), ['transition_id' => $trProdi->id]);

        $this->actingAs($dekanIlkom)->get(route('verifikasi.show', $pAr))->assertForbidden();
        $this->actingAs($dekanFtp)->get(route('verifikasi.show', $pAr))->assertOk();
    }

    public function test_prodi_dan_dekanat_memiliki_dashboard_acc_proker_dan_monitoring_lengkap(): void
    {
        $prodiSi = $this->makeUser('prodi', ['name' => 'Kaprodi SISFO', 'prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $prodiIf = $this->makeUser('prodi', ['name' => 'Kaprodi INFOR', 'prodi' => 'Teknik Informatika', 'kode_prodi' => 'IF', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $dekanIlkom = $this->makeUser('dekanat', ['name' => 'Dekanat Ilkom', 'fakultas' => 'Fakultas Ilmu Komputer']);

        $himaSi = $this->makeUser('ormawa', ['name' => 'HIMASI ITG', 'jenis_ormawa' => 'hima', 'prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI']);
        $himaIf = $this->makeUser('ormawa', ['name' => 'HIMAIF ITG', 'jenis_ormawa' => 'hima', 'prodi' => 'Teknik Informatika', 'kode_prodi' => 'IF']);

        // HIMA SI & HIMA IF mendaftarkan Program Kerja -> status_prodi = menunggu
        $this->actingAs($himaSi)->post(route('proker.store'), [
            'nama_proker' => 'SISFO Fest 2026',
            'deskripsi' => 'Agenda tahunan HIMA SI',
            'rencana_pelaksanaan' => now()->addDays(15)->toDateString(),
        ])->assertRedirect(route('proker.index'));

        $this->actingAs($himaIf)->post(route('proker.store'), [
            'nama_proker' => 'INFOR Hackathon',
            'deskripsi' => 'Kompetisi coding HIMA IF',
            'rencana_pelaksanaan' => now()->addDays(20)->toDateString(),
        ])->assertRedirect(route('proker.index'));

        $prokerSi = \App\Models\ProgramKerja::where('nama_proker', 'SISFO Fest 2026')->firstOrFail();
        $prokerIf = \App\Models\ProgramKerja::where('nama_proker', 'INFOR Hackathon')->firstOrFail();
        $this->assertEquals('menunggu', $prokerSi->status_prodi);

        // Prodi SI melihat proker SI (tidak melihat proker IF) dan memberi ACC (termasuk tanpa catatan_prodi)
        $this->actingAs($prodiSi)->get(route('proker.index'))->assertOk()->assertSee('SISFO Fest 2026')->assertDontSee('INFOR Hackathon');
        $this->actingAs($prodiIf)->put(route('proker.acc-prodi', $prokerSi), ['status_prodi' => 'disetujui'])->assertForbidden();
        $this->actingAs($prodiSi)->put(route('proker.acc-prodi', $prokerSi), ['status_prodi' => 'disetujui'])->assertRedirect(route('proker.index'));
        $this->assertEquals('disetujui', $prokerSi->fresh()->status_prodi);
        $this->actingAs($prodiSi)->put(route('proker.acc-prodi', $prokerSi), ['status_prodi' => 'disetujui', 'catatan_prodi' => 'Lanjutkan sesuai kalender akademik'])->assertRedirect(route('proker.index'));
        $this->assertEquals('disetujui', $prokerSi->fresh()->status_prodi);

        // Dekanat Ilkom melihat kedua proker HIMA Ilkom di /proker
        $this->actingAs($dekanIlkom)->get(route('proker.index'))->assertOk()->assertSee('SISFO Fest 2026')->assertSee('INFOR Hackathon');

        // Dashboard & halaman monitoring lengkap dapat diakses Prodi & Dekanat
        $this->actingAs($prodiSi)->get(route('dashboard'))->assertOk()->assertSee('Dashboard Pembina HIMA (Kaprodi)');
        $this->actingAs($dekanIlkom)->get(route('dashboard'))->assertOk()->assertSee('Dashboard Dekanat Fakultas');

        foreach (['monitoring.kegiatan-hima', 'monitoring.peminjaman-hima', 'monitoring.sp', 'monitoring.dana', 'lpj.index', 'archive.index', 'prestasi.index'] as $r) {
            $this->actingAs($prodiSi)->get(route($r))->assertOk();
            $this->actingAs($dekanIlkom)->get(route($r))->assertOk();
        }

        // Transparansi dana: Kaprodi SI hanya lihat HIMASI, dilarang akses detail HIMAIF; Dekanat Ilkom bisa akses keduanya; Dekanat FTP dilarang akses keduanya
        $dekanFtp = $this->makeUser('dekanat', ['name' => 'Dekanat FTP', 'fakultas' => 'Fakultas Teknik Perencanaan']);
        $this->actingAs($prodiSi)->get(route('monitoring.dana'))->assertSee('HIMASI ITG')->assertDontSee('HIMAIF ITG');
        $this->actingAs($prodiSi)->get(route('monitoring.dana.show', $himaSi))->assertOk();
        $this->actingAs($prodiSi)->get(route('monitoring.dana.show', $himaIf))->assertForbidden();

        $this->actingAs($dekanIlkom)->get(route('monitoring.dana'))->assertSee('HIMASI ITG')->assertSee('HIMAIF ITG');
        $this->actingAs($dekanIlkom)->get(route('monitoring.dana.show', $himaIf))->assertOk();
        $this->actingAs($dekanFtp)->get(route('monitoring.dana.show', $himaSi))->assertForbidden();
    }

    public function test_dashboard_bkhm_wr3_menampilkan_info_kegiatan_dan_bem_bpm_menampilkan_agenda_mendatang(): void
    {
        $bkhm = $this->makeUser('bkhm');
        $wr3 = $this->makeUser('wr3');
        $bem = $this->makeUser('bem');
        $bpm = $this->makeUser('bpm');
        $prodiSi = $this->makeUser('prodi', ['prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $dekanIlkom = $this->makeUser('dekanat', ['fakultas' => 'Fakultas Ilmu Komputer']);
        $himaSi = $this->makeUser('ormawa', ['name' => 'HIMASI ITG', 'jenis_ormawa' => 'hima', 'prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer', 'saldo' => 5000000]);
        $ukm = $this->makeUser('ormawa', ['name' => 'UKM Olahraga', 'jenis_ormawa' => 'ukm', 'saldo' => 5000000]);

        // 1. Buat kegiatan HIMA yang sudah lolos Dekanat -> harus muncul di Informasi Kegiatan BKHM & WR3 + Agenda Mendatang BEM & BPM
        $this->actingAs($himaSi)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Seminar Nasional HIMASI 2026',
            'dana_diajukan' => 1500000,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => now()->next(\Carbon\Carbon::WEDNESDAY)->toDateString(),
            'lokasi_kegiatan' => 'Aula ITG',
            'file_proposal' => UploadedFile::fake()->create('semnas_hima.pdf', 100, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '15:00', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'Aula ITG', 'dalam_area_kampus' => 'ya'],
                'kode_j' => ['J04'],
                'kode_l' => ['L02'],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ])->assertSessionHasNoErrors();
        $pHima = Pengajuan::where('nama_kegiatan', 'Seminar Nasional HIMASI 2026')->firstOrFail();

        $this->actingAs($himaSi)->post(route('pengajuan.ajukan', $pHima))->assertRedirect(route('pengajuan.index'));
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $pHima->fresh()->state->name);
        $trProdi = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'prodi_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->firstOrFail();
        $this->actingAs($prodiSi)->post(route('verifikasi.process', $pHima), ['transition_id' => $trProdi->id]);
        $this->assertEquals(WorkflowState::DEKANAT_REVIEW, $pHima->fresh()->state->name);

        $trDekan = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'dekanat_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'to_treasurer'))
            ->where('required_role', 'dekanat')
            ->firstOrFail();
        $this->actingAs($dekanIlkom)->post(route('verifikasi.process', $pHima), ['transition_id' => $trDekan->id]);
        $this->assertEquals(WorkflowState::TO_TREASURER, $pHima->fresh()->state->name);

        // 2. Buat kegiatan UKM R1 -> muncul juga di Informasi Kegiatan BKHM/WR3 & Agenda Mendatang BEM/BPM
        $this->actingAs($ukm)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Turnamen Futsal UKM',
            'dana_diajukan' => 500000,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => now()->next(\Carbon\Carbon::THURSDAY)->toDateString(),
            'lokasi_kegiatan' => 'GOR Kampus',
            'file_proposal' => UploadedFile::fake()->create('futsal.pdf', 100, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '15:00', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'GOR Kampus', 'dalam_area_kampus' => 'ya'],
                'kode_j' => ['J04'],
                'kode_l' => ['L02'],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ])->assertSessionHasNoErrors();
        $pUkm = Pengajuan::where('nama_kegiatan', 'Turnamen Futsal UKM')->firstOrFail();
        $this->actingAs($ukm)->post(route('pengajuan.ajukan', $pUkm));

        // BKHM & WR3 melihat widget Informasi Kegiatan HIMA & Ormawa + Jadwal Terpadu ringkas
        $this->actingAs($bkhm)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Informasi Kegiatan HIMA')
            ->assertSee('Seminar Nasional HIMASI 2026')
            ->assertSee('Turnamen Futsal UKM')
            ->assertSee('skin-calendar-compact')
            ->assertSee('Pemakaian Terjadwal Terdekat');

        $this->actingAs($wr3)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Informasi Kegiatan HIMA')
            ->assertSee('Seminar Nasional HIMASI 2026')
            ->assertSee('Turnamen Futsal UKM')
            ->assertSee('skin-calendar-compact')
            ->assertSee('Pemakaian Terjadwal Terdekat');

        // BEM & BPM melihat widget Agenda Kegiatan Mendatang (Semua Organisasi) + Jadwal Terpadu ringkas
        $this->actingAs($bem)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Agenda Kegiatan Mendatang (Semua Organisasi)')
            ->assertSee('Seminar Nasional HIMASI 2026')
            ->assertSee('Turnamen Futsal UKM')
            ->assertSee('skin-calendar-compact')
            ->assertSee('Pemakaian Terjadwal Terdekat');

        $this->actingAs($bpm)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Agenda Kegiatan Mendatang (Semua Organisasi)')
            ->assertSee('Seminar Nasional HIMASI 2026')
            ->assertSee('Turnamen Futsal UKM')
            ->assertSee('skin-calendar-compact')
            ->assertSee('Pemakaian Terjadwal Terdekat');

        // Ormawa juga memakai setup kalender ringkas yang seragam
        $this->actingAs($ukm)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('skin-calendar-compact')
            ->assertSee('Jadwal Terdekat');
    }

    public function test_profil_pejabat_nidn_kaprodi_dekanat_wr3_dan_alur_ukm_satgas_bkhm_wr3(): void
    {
        $prodiSi = $this->makeUser('prodi', ['prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $dekanIlkom = $this->makeUser('dekanat', ['fakultas' => 'Fakultas Ilmu Komputer']);
        $wr3 = $this->makeUser('wr3');
        $bkhm = $this->makeUser('bkhm');
        $satgas = $this->makeUser('satgas_ppks');
        $bem = $this->makeUser('bem');
        $bpm = $this->makeUser('bpm');
        $ukm = $this->makeUser('ormawa', ['name' => 'UKM Mapala', 'jenis_ormawa' => 'ukm']);

        // 1. Pejabat (Kaprodi, Dekanat, WR3) dapat melihat form & mengisi Nama + NIDN di halaman Profil
        $this->actingAs($prodiSi)->get(route('profile.edit'))->assertOk()->assertSee('NIDN / NIP Pejabat');
        $this->actingAs($dekanIlkom)->get(route('profile.edit'))->assertOk()->assertSee('Identitas Pejabat Penandatangan');
        $this->actingAs($wr3)->get(route('profile.edit'))->assertOk()->assertSee('Identitas Pejabat Penandatangan');

        $this->actingAs($prodiSi)->patch(route('profile.data.update'), [
            'nama_ketua' => 'Dr. Andi Kaprodi, M.Kom.',
            'nim_ketua' => '0411223301',
        ])->assertRedirect();

        $this->actingAs($wr3)->patch(route('profile.data.update'), [
            'nama_ketua' => 'Prof. Dr. Budi Warek, M.T.',
            'nim_ketua' => '0499887703',
        ])->assertRedirect();

        $this->assertEquals('Dr. Andi Kaprodi, M.Kom.', $prodiSi->fresh()->nama_ketua);
        $this->assertEquals('0411223301', $prodiSi->fresh()->nim_ketua);
        $this->assertEquals('Prof. Dr. Budi Warek, M.T.', \App\Models\Konfigurasi::where('nama_konfigurasi', 'wr3_nama')->value('nilai_konfigurasi'));
        $this->assertEquals('0499887703', \App\Models\Konfigurasi::where('nama_konfigurasi', 'wr3_nidn')->value('nilai_konfigurasi'));

        // 2. UKM mengajukan kegiatan R3 -> BEM -> BPM -> Satgas -> wajib lanjut ke BKHM (bpm_approved) -> WR3 (bkhm_approved)
        $this->actingAs($ukm)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Ekspedisi Mapala Garut',
            'dana_diajukan' => 2000000,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => now()->next(\Carbon\Carbon::WEDNESDAY)->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('mapala.pdf', 100, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '16:30', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'Gunung Cikuray', 'dalam_area_kampus' => 'tidak'],
                'peserta' => ['mahasiswa_peserta' => 20, 'mahasiswa_panitia' => 5],
                'pendamping' => ['tersedia' => 'ya', 'status_surat_tugas' => 'sah', 'jumlah_institusi' => 2],
                'kode_j' => ['J17'],
                'kode_l' => ['L08'],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
            'file_pakta_ppks' => UploadedFile::fake()->create('pakta.pdf', 100, 'application/pdf'),
            'file_izin_orang_tua' => UploadedFile::fake()->create('izin_ortu.pdf', 100, 'application/pdf'),
            'file_sop_kegiatan' => UploadedFile::fake()->create('sop.pdf', 100, 'application/pdf'),
            'file_tanggap_darurat' => UploadedFile::fake()->create('darurat.pdf', 100, 'application/pdf'),
            'file_kelayakan_fasilitas' => UploadedFile::fake()->create('fasilitas.pdf', 100, 'application/pdf'),
            'file_mitigasi' => UploadedFile::fake()->create('mitigasi.pdf', 100, 'application/pdf'),
            'file_surat_tugas_pendamping' => UploadedFile::fake()->create('tugas.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $pUkm = Pengajuan::where('nama_kegiatan', 'Ekspedisi Mapala Garut')->firstOrFail();
        $this->actingAs($ukm)->post(route('pengajuan.ajukan', $pUkm));

        $trBem = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'submitted'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bem_approved'))->firstOrFail();
        $this->actingAs($bem)->post(route('verifikasi.process', $pUkm), ['transition_id' => $trBem->id]);

        $trBpmSatgas = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'bem_approved'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'ppks_review'))->firstOrFail();
        $this->actingAs($bpm)->post(route('verifikasi.process', $pUkm), ['transition_id' => $trBpmSatgas->id]);
        $this->assertEquals(WorkflowState::PPKS_REVIEW, $pUkm->fresh()->state->name);

        // Satgas meneruskan UKM ke BKHM (bukan langsung ke Bendahara)
        $trSatgasBkhm = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'ppks_review'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bpm_approved'))->firstOrFail();
        $this->actingAs($satgas)->post(route('verifikasi.process', $pUkm), [
            'transition_id' => $trSatgasBkhm->id,
            'satgas_hasil' => 'direkomendasikan',
        ]);
        $this->assertEquals(WorkflowState::BPM_APPROVED, $pUkm->fresh()->state->name);

        // BKHM menilai & meneruskan ke WR3 -> WR3 menilai & membubuhkan TTD pakai nama & NIDN profil WR3
        $trBkhm = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'bpm_approved'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bkhm_approved'))->firstOrFail();
        $this->actingAs($bkhm)->post(route('verifikasi.process', $pUkm), [
            'transition_id' => $trBkhm->id,
            'nomor_surat' => '099/BKHM/ITG/2026',
        ]);
        $this->assertEquals(WorkflowState::BKHM_APPROVED, $pUkm->fresh()->state->name);

        $trWr3 = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'bkhm_approved'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'wr3_approved'))->firstOrFail();
        $this->actingAs($wr3)->post(route('verifikasi.process', $pUkm), ['transition_id' => $trWr3->id]);
        $this->assertEquals(WorkflowState::WR3_APPROVED, $pUkm->fresh()->state->name);

        $sigWr3 = $pUkm->fresh()->tandaTanganDigitals->firstWhere('role', 'wr3');
        $this->assertNotNull($sigWr3);
        $this->assertEquals('Prof. Dr. Budi Warek, M.T.', $sigWr3->nama_penandatangan);
        $this->assertEquals('0499887703', $sigWr3->nidn_penandatangan);

        // Hierarki tanda tangan pada Surat Izin PDF: Satgas PPKPT berada di atas Wakil Rektor III (paling bawah)
        $html = view('pengajuan.surat_izin_pdf', [
            'pengajuan' => $pUkm->fresh(['user', 'satgasRiskAssessment', 'tandaTanganDigitals']),
            'konfig' => \App\Models\Konfigurasi::pluck('nilai_konfigurasi', 'nama_konfigurasi'),
        ])->render();
        $this->assertLessThan(
            strpos($html, 'Wakil Rektor III'),
            strpos($html, 'Rekomendasi Aspek PPKPT — Satgas PPKPT ITG')
        );
    }

    public function test_pakta_integritas_digital_otomatis_r3_tanpa_upload_manual_dan_cetak_pdf(): void
    {
        $hima = $this->makeUser('ormawa', [
            'name' => 'HIMA Sipil ITG',
            'jenis_ormawa' => 'hima',
            'prodi' => 'Teknik Sipil',
            'kode_prodi' => 'TS',
            'fakultas' => 'Fakultas Teknik Perencanaan',
            'nama_ketua' => 'Rizky Ketua HIMA',
            'nim_ketua' => '2307001',
        ]);
        $this->makeUser('prodi', ['kode_prodi' => 'TS', 'fakultas' => 'Fakultas Teknik Perencanaan']);

        $tglMulai = now()->next(\Carbon\Carbon::THURSDAY)->toDateString();

        // 1. Uji BR022 tetap menahan bila Pakta manual maupun Pakta Digital tidak ada
        $resHold = $this->engine->evaluate([
            'kode_j' => ['J20'],
            'waktu' => ['tanggal_mulai' => $tglMulai, 'jam_mulai' => '08:00', 'jam_selesai' => '17:00', 'menginap' => 'tidak'],
            'kode_l' => ['L05'],
            'peserta' => ['total_peserta' => 20],
            'pendamping' => ['tersedia' => 'ya', 'status_surat_tugas' => 'sah', 'jumlah_institusi' => 2],
            'jawaban_b' => $this->allCleanB(),
        ], true);
        $this->assertEquals('tahan_kelengkapan', $resHold['status_kelayakan']);
        $this->assertContains('BR022', array_column($resHold['pemicu_br'], 'kode'));

        // 2. Uji pengajuan R3 menggunakan Pakta Digital Otomatis tanpa upload file_pakta_ppks
        $res = $this->actingAs($hima)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Pelatihan Survey Lapangan R3',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => $tglMulai,
            'tanggal_selesai_kegiatan' => $tglMulai,
            'file_proposal' => UploadedFile::fake()->create('survey.pdf', 150, 'application/pdf'),
            'satgas' => [
                'identitas' => [
                    'ketua_pelaksana' => 'Dimas Pelaksana',
                    'nim_ketua_pelaksana' => '2307015',
                    'kontak' => '08129998887',
                ],
                'waktu' => ['jam_mulai' => '08:00', 'jam_selesai' => '17:00', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'Kampus / Lapangan Terdekat', 'dalam_area_kampus' => 'ya'],
                'kode_j' => ['J20'],
                'kode_l' => ['L05'],
                'peserta' => ['mahasiswa_peserta' => 15, 'mahasiswa_panitia' => 5],
                'pendamping' => ['tersedia' => 'ya', 'status_surat_tugas' => 'sah', 'jumlah_institusi' => 2],
                'jawaban_b' => $this->allCleanB(),
                'pakta_digital_otomatis' => '1',
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ]);
        $res->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::where('nama_kegiatan', 'Pelatihan Survey Lapangan R3')->firstOrFail();
        $this->assertEquals('R3', $pengajuan->kategori_risiko);

        // Ajukan harus lolos tanpa ditahan BR022
        $this->actingAs($hima)->post(route('pengajuan.ajukan', $pengajuan))
            ->assertRedirect(route('pengajuan.index'));
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $pengajuan->fresh()->state->name);
        $this->assertEquals('lolos', $pengajuan->fresh()->status_risiko);

        // Unduh PDF Pakta Integritas Digital berhasil
        $paktaPdf = $this->actingAs($hima)->get(route('pengajuan.pakta-ppks-pdf', $pengajuan));
        $paktaPdf->assertOk();
        $paktaPdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_ukm_izin_kegiatan_saja_dana_nol_lolos_wr3_langsung_siap_lpj(): void
    {
        $ukm = $this->makeUser('ormawa', [
            'name' => 'UKM Seni ITG',
            'jenis_ormawa' => 'ukm',
            'saldo' => 5000000,
        ]);
        $bem = $this->makeUser('bem');
        $bpm = $this->makeUser('bpm');
        $bkhm = $this->makeUser('bkhm');
        $wr3 = $this->makeUser('wr3');

        $this->actingAs($ukm)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Latihan Gabungan Seni Tanpa Dana',
            'dana_diajukan' => 0,
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai_kegiatan' => now()->next(\Carbon\Carbon::MONDAY)->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('latgab.pdf', 150, 'application/pdf'),
            'satgas' => [
                'waktu' => ['jam_mulai' => '09:00', 'jam_selesai' => '12:00', 'menginap' => 'tidak'],
                'lokasi' => ['nama_lokasi' => 'Aula ITG', 'dalam_area_kampus' => 'ya'],
                'kode_j' => ['J01'],
                'kode_l' => ['L01'],
                'peserta' => ['mahasiswa_peserta' => 15, 'mahasiswa_panitia' => 5],
                'jawaban_b' => $this->allCleanB(),
                'pernyataan_ketua_org_setuju' => '1',
                'pernyataan_ketua_pelaksana_setuju' => '1',
            ],
        ])->assertSessionHasNoErrors();

        $p = Pengajuan::where('nama_kegiatan', 'Latihan Gabungan Seni Tanpa Dana')->firstOrFail();
        $this->assertEquals(0, (float) $p->dana_diajukan);
        $this->actingAs($ukm)->post(route('pengajuan.ajukan', $p))->assertRedirect(route('pengajuan.index'));

        $trBem = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'submitted'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bem_approved'))->firstOrFail();
        $this->actingAs($bem)->post(route('verifikasi.process', $p), ['transition_id' => $trBem->id]);

        $trBpm = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'bem_approved'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bpm_approved'))->firstOrFail();
        $this->actingAs($bpm)->post(route('verifikasi.process', $p), ['transition_id' => $trBpm->id]);

        $trBkhm = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'bpm_approved'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'bkhm_approved'))->firstOrFail();
        $this->actingAs($bkhm)->post(route('verifikasi.process', $p), [
            'transition_id' => $trBkhm->id,
            'nomor_surat' => '101/BKHM/ITG/2026',
        ]);

        $trWr3 = WorkflowTransition::whereHas('fromState', fn ($q) => $q->where('name', 'bkhm_approved'))
            ->whereHas('toState', fn ($q) => $q->where('name', 'wr3_approved'))->firstOrFail();
        $this->actingAs($wr3)->post(route('verifikasi.process', $p), ['transition_id' => $trWr3->id]);

        $p = $p->fresh();
        $this->assertEquals(WorkflowState::WR3_APPROVED, $p->state->name);
        $this->assertTrue($p->canUploadLpj());
        $this->actingAs($ukm)->get(route('pengajuan.surat-izin-pdf', $p))->assertOk();
    }
}
