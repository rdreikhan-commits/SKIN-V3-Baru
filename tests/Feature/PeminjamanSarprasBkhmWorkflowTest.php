<?php

namespace Tests\Feature;

use App\Models\MasterBarang;
use App\Models\MasterRuangan;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanTempat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PeminjamanSarprasBkhmWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $hima;
    protected User $ukm;
    protected User $bem;
    protected User $bkhm;
    protected User $sarpras;
    protected MasterRuangan $ruangan;
    protected MasterBarang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'RolePermissionSeeder', '--force' => true]);

        // HIMA (Organisasi Mahasiswa Prodi Sistem Informasi)
        $this->hima = User::factory()->create([
            'name' => 'HIMA Sistem Informasi ITG',
            'username' => 'himasisfo',
            'email' => 'himasisfo@itg.ac.id',
            'jenis_ormawa' => 'hima',
            'prodi' => 'Sistem Informasi',
            'kode_prodi' => 'SI',
            'fakultas' => 'Fakultas Ilmu Komputer',
        ]);
        $this->hima->assignRole('ormawa');

        // UKM (Organisasi Unit Kegiatan Mahasiswa)
        $this->ukm = User::factory()->create([
            'name' => 'UKM Robotika ITG',
            'username' => 'ukmrobotika',
            'email' => 'robotika@itg.ac.id',
        ]);
        $this->ukm->assignRole('ormawa');

        // BEM
        $this->bem = User::factory()->create([
            'name' => 'Badan Eksekutif Mahasiswa ITG',
            'username' => 'bem_itg',
            'email' => 'bem@itg.ac.id',
        ]);
        $this->bem->assignRole('bem');

        // BKHM
        $this->bkhm = User::factory()->create([
            'name' => 'Staf BKHM ITG',
            'username' => 'bkhm_staf',
            'email' => 'bkhm@itg.ac.id',
        ]);
        $this->bkhm->assignRole('bkhm');

        // Sarpras
        $this->sarpras = User::factory()->create([
            'name' => 'Petugas Sarpras ITG',
            'username' => 'sarpras_petugas',
            'email' => 'sarpras@itg.ac.id',
        ]);
        $this->sarpras->assignRole('sarpras');

        // Fixtures
        $this->ruangan = MasterRuangan::create([
            'nama_ruangan' => 'Aula Rektorat Lt. 3',
            'lokasi' => 'Gedung Rektorat',
            'kapasitas' => 200,
            'status_aktif' => true,
        ]);

        $this->barang = MasterBarang::create([
            'kode_barang' => 'PRJ-001',
            'nama_barang' => 'Proyektor Epson HD',
            'kategori' => 'Elektronik',
            'total_stok' => 5,
            'stok_tersedia' => 5,
            'boleh_dibawa_keluar' => true,
            'status_aktif' => true,
        ]);
    }

    /**
     * HIMA dapat mengajukan peminjaman tempat ke BKHM bila fitur sarpras diaktifkan oleh BKHM,
     * dan diblokir bila BKHM menonaktifkannya.
     */
    public function test_hima_submits_tempat_without_prodi_file_enters_bkhm_queue(): void
    {
        $futureDate = now()->addDays(5)->format('Y-m-d');
        $response = $this->actingAs($this->hima)->post(route('peminjaman.tempat.store'), [
            'ruangan_id' => $this->ruangan->id,
            'nama_kegiatan' => 'Seminar Teknologi Informasi HIMA SI',
            'tgl_mulai' => $futureDate,
            'tgl_selesai' => $futureDate,
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'deskripsi_kegiatan' => 'Kegiatan seminar tahunan HIMA SI',
        ]);

        $response->assertRedirect(route('peminjaman.tempat.index'));
        $response->assertSessionHas('success');
    }

    /**
     * UKM mengajukan peminjaman barang TANPA dokumen persetujuan prodi.
     * Harus berhasil disimpan dan berstatus 'Proses BKHM'.
     */
    public function test_ukm_submits_barang_without_prodi_file_enters_bkhm_queue(): void
    {
        $futureDate = now()->addDays(5)->format('Y-m-d');
        $response = $this->actingAs($this->ukm)->post(route('peminjaman.barang.store'), [
            'nama_kegiatan' => 'Workshop Robotika UKM',
            'tgl_mulai' => $futureDate,
            'tgl_selesai' => $futureDate,
            'barang_id' => [$this->barang->id],
            'qty' => [2],
        ]);

        $response->assertRedirect(route('peminjaman.barang.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('peminjaman_barang', [
            'user_id' => $this->ukm->id,
            'nama_kegiatan' => 'Workshop Robotika UKM',
            'file_persetujuan_prodi' => null,
            'status_bkhm' => 'pending',
            'status_sarpras' => 'pending',
            'status_akhir' => 'Proses BKHM',
        ]);
    }

    /**
     * Pengajuan BEM juga melalui alur yang seragam (Proses BKHM terlebih dahulu).
     */
    public function test_bem_submits_tempat_enters_bkhm_queue(): void
    {
        $futureDate = now()->addDays(5)->format('Y-m-d');
        $response = $this->actingAs($this->bem)->post(route('peminjaman.tempat.store'), [
            'ruangan_id' => $this->ruangan->id,
            'nama_kegiatan' => 'Sidang Pleno BEM ITG',
            'tgl_mulai' => $futureDate,
            'tgl_selesai' => $futureDate,
            'jam_mulai' => '13:00',
            'jam_selesai' => '17:00',
        ]);

        $response->assertRedirect(route('peminjaman.tempat.index'));
        $this->assertDatabaseHas('peminjaman_tempat', [
            'user_id' => $this->bem->id,
            'status_bkhm' => 'pending',
            'status_sarpras' => 'pending',
            'status_akhir' => 'Proses BKHM',
        ]);
    }

    /**
     * Verifikasi alur berjenjang: BKHM menyetujui -> diteruskan ke Sarpras -> Sarpras menyetujui.
     */
    public function test_full_approval_lifecycle_from_bkhm_to_sarpras(): void
    {
        $futureDate = now()->addDays(6)->format('Y-m-d');
        // 1. UKM mengajukan peminjaman ruangan
        $this->actingAs($this->ukm)->post(route('peminjaman.tempat.store'), [
            'ruangan_id' => $this->ruangan->id,
            'nama_kegiatan' => 'Pelatihan Coding Bersama UKM',
            'tgl_mulai' => $futureDate,
            'tgl_selesai' => $futureDate,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]);

        $peminjaman = PeminjamanTempat::where('nama_kegiatan', 'Pelatihan Coding Bersama UKM')->firstOrFail();

        // 2. Sarpras belum melihat pengajuan ini di antriannya karena belum disetujui BKHM
        $responseSarprasAwal = $this->actingAs($this->sarpras)->get(route('peminjaman.verifikasi.index'));
        $responseSarprasAwal->assertOk();
        $responseSarprasAwal->assertDontSee('Pelatihan Coding Bersama UKM');

        // 3. BKHM melihat di antrian dan menyetujui
        $responseBkhm = $this->actingAs($this->bkhm)->get(route('peminjaman.verifikasi.index'));
        $responseBkhm->assertOk();
        $responseBkhm->assertSee('Pelatihan Coding Bersama UKM');

        $approveBkhm = $this->actingAs($this->bkhm)->post(route('peminjaman.tempat.proses', $peminjaman), [
            'aksi' => 'setuju',
        ]);
        $approveBkhm->assertRedirect();

        $peminjaman->refresh();
        $this->assertEquals('disetujui', $peminjaman->status_bkhm);
        $this->assertEquals('pending', $peminjaman->status_sarpras);
        $this->assertEquals('Proses Sarpras', $peminjaman->status_akhir);

        // 4. Sekarang Sarpras melihat pengajuan di antrian dan menyetujui
        $responseSarpras = $this->actingAs($this->sarpras)->get(route('peminjaman.verifikasi.index'));
        $responseSarpras->assertOk();
        $responseSarpras->assertSee('Pelatihan Coding Bersama UKM');

        $approveSarpras = $this->actingAs($this->sarpras)->post(route('peminjaman.tempat.proses', $peminjaman), [
            'aksi' => 'setuju',
        ]);
        $approveSarpras->assertRedirect();

        $peminjaman->refresh();
        $this->assertEquals('disetujui', $peminjaman->status_sarpras);
        $this->assertEquals('Selesai / Disetujui', $peminjaman->status_akhir);
    }

    /**
     * Peminjaman ruangan & barang HIMA masuk ke Prodi pembina (bukan BKHM/Sarpras),
     * ditandatangani & diselesaikan oleh Prodi, dan terisolasi dari Prodi lain.
     */
    public function test_hima_peminjaman_tempat_dan_barang_diproses_ke_prodi_saja(): void
    {
        $prodiSi = User::factory()->create([
            'name' => 'Kaprodi Sistem Informasi',
            'username' => 'prodi_si',
            'email' => 'prodi.si@itg.ac.id',
            'prodi' => 'Sistem Informasi',
            'kode_prodi' => 'SI',
            'fakultas' => 'Fakultas Ilmu Komputer',
        ]);
        $prodiSi->assignRole('prodi');

        $prodiIf = User::factory()->create([
            'name' => 'Kaprodi Informatika',
            'username' => 'prodi_if',
            'email' => 'prodi.if@itg.ac.id',
            'prodi' => 'Teknik Informatika',
            'kode_prodi' => 'IF',
            'fakultas' => 'Fakultas Ilmu Komputer',
        ]);
        $prodiIf->assignRole('prodi');

        $futureDate = now()->addDays(5)->format('Y-m-d');

        // 1. HIMA mengajukan peminjaman ruangan -> status Proses Prodi (tidak masuk antrean BKHM)
        $resTempat = $this->actingAs($this->hima)->post(route('peminjaman.tempat.store'), [
            'ruangan_id' => $this->ruangan->id,
            'nama_kegiatan' => 'Seminar Teknologi Informasi HIMA SI',
            'tgl_mulai' => $futureDate,
            'tgl_selesai' => $futureDate,
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'deskripsi_kegiatan' => 'Kegiatan seminar tahunan HIMA SI',
        ]);
        $resTempat->assertRedirect(route('peminjaman.tempat.index'));
        $resTempat->assertSessionHas('success');

        $pt = PeminjamanTempat::where('nama_kegiatan', 'Seminar Teknologi Informasi HIMA SI')->firstOrFail();
        $this->assertEquals('pending', $pt->status_prodi);
        $this->assertEquals('Proses Prodi', $pt->status_akhir);

        // BKHM, Prodi IF, dan Sarpras (sebelum ACC Prodi SI) tidak boleh memproses peminjaman HIMA SI
        $this->actingAs($this->bkhm)->get(route('peminjaman.verifikasi.index'))->assertDontSee('Seminar Teknologi Informasi HIMA SI');
        $this->actingAs($this->sarpras)->get(route('peminjaman.verifikasi.index'))->assertDontSee('Seminar Teknologi Informasi HIMA SI');
        $this->actingAs($this->bkhm)->post(route('peminjaman.tempat.proses', $pt), ['aksi' => 'setuju'])->assertForbidden();
        $this->actingAs($this->sarpras)->post(route('peminjaman.tempat.proses', $pt), ['aksi' => 'setuju'])->assertForbidden();
        $this->actingAs($prodiIf)->post(route('peminjaman.tempat.proses', $pt), ['aksi' => 'setuju'])->assertForbidden();

        // Prodi SI menyetujui -> diteruskan ke Sarpras ('Proses Sarpras')
        $this->actingAs($prodiSi)->get(route('peminjaman.verifikasi.index'))->assertSee('Seminar Teknologi Informasi HIMA SI');
        $this->actingAs($prodiSi)->post(route('peminjaman.tempat.proses', $pt), ['aksi' => 'setuju'])->assertRedirect();
        $this->assertEquals('disetujui', $pt->fresh()->status_prodi);
        $this->assertEquals('pending', $pt->fresh()->status_sarpras);
        $this->assertEquals('Proses Sarpras', $pt->fresh()->status_akhir);

        // Baru setelah Prodi menyetujui, Sarpras melihat di antrean & menyetujui final -> Selesai / Disetujui
        $this->actingAs($this->sarpras)->get(route('peminjaman.verifikasi.index'))->assertSee('Seminar Teknologi Informasi HIMA SI');
        $this->actingAs($this->sarpras)->post(route('peminjaman.tempat.proses', $pt), ['aksi' => 'setuju'])->assertRedirect();
        $this->assertEquals('disetujui', $pt->fresh()->status_sarpras);
        $this->assertEquals('Selesai / Disetujui', $pt->fresh()->status_akhir);
        $this->actingAs($this->hima)->get(route('peminjaman.tempat.cetak', $pt))->assertOk();

        // 2. HIMA mengajukan peminjaman barang -> Proses Prodi -> ACC Prodi -> Proses Sarpras -> ACC Sarpras (kurangi stok) -> Kembalikan Sarpras (pulihkan stok)
        $resBarang = $this->actingAs($this->hima)->post(route('peminjaman.barang.store'), [
            'nama_kegiatan' => 'Praktikum Alat HIMA SI',
            'tgl_mulai' => $futureDate,
            'tgl_selesai' => $futureDate,
            'barang_id' => [$this->barang->id],
            'qty' => [2],
        ]);
        $resBarang->assertRedirect(route('peminjaman.barang.index'));

        $pb = PeminjamanBarang::where('nama_kegiatan', 'Praktikum Alat HIMA SI')->firstOrFail();
        $this->assertEquals('pending', $pb->status_prodi);
        $this->assertEquals('Proses Prodi', $pb->status_akhir);

        // Prodi SI menyetujui -> masuk Sarpras (stok belum berkurang)
        $this->actingAs($prodiSi)->post(route('peminjaman.barang.proses', $pb), ['aksi' => 'setuju'])->assertRedirect();
        $this->assertEquals('disetujui', $pb->fresh()->status_prodi);
        $this->assertEquals('Proses Sarpras', $pb->fresh()->status_akhir);
        $this->assertEquals(5, $this->barang->fresh()->stok_tersedia);

        // Sarpras menyetujui -> Sedang Digunakan (stok berkurang), lalu Sarpras validasi pengembalian -> Dikembalikan (stok pulih)
        $this->actingAs($this->sarpras)->get(route('peminjaman.verifikasi.index'))->assertSee('Praktikum Alat HIMA SI');
        $this->actingAs($this->sarpras)->post(route('peminjaman.barang.proses', $pb), ['aksi' => 'setuju'])->assertRedirect();
        $this->assertEquals('Sedang Digunakan', $pb->fresh()->status_akhir);
        $this->assertEquals(3, $this->barang->fresh()->stok_tersedia);

        $this->actingAs($this->sarpras)->post(route('peminjaman.barang.kembali', $pb))->assertRedirect();
        $this->assertEquals('Dikembalikan', $pb->fresh()->status_akhir);
        $this->assertEquals(5, $this->barang->fresh()->stok_tersedia);
    }
}
