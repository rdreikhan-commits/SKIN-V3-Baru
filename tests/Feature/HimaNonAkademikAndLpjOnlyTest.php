<?php

namespace Tests\Feature;

use App\Models\MasterRuangan;
use App\Models\MasterBarang;
use App\Models\Pengajuan;
use App\Models\User;
use App\Models\WorkflowState;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HimaNonAkademikAndLpjOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(WorkflowSeeder::class);

        // Uji skenario di mana BKHM menonaktifkan fitur sarpras, proker, prestasi, dan persuratan untuk HIMA
        \App\Models\HimaFiturSetting::create(['fitur_key' => 'sarpras', 'fitur_label' => 'Sarpras', 'is_aktif' => false]);
        \App\Models\HimaFiturSetting::create(['fitur_key' => 'proker', 'fitur_label' => 'Proker', 'is_aktif' => false]);
        \App\Models\HimaFiturSetting::create(['fitur_key' => 'prestasi', 'fitur_label' => 'Prestasi', 'is_aktif' => false]);
        \App\Models\HimaFiturSetting::create(['fitur_key' => 'persuratan', 'fitur_label' => 'Persuratan', 'is_aktif' => false]);
        \App\Models\HimaFiturSetting::create(['fitur_key' => 'pengajuan', 'fitur_label' => 'Pengajuan', 'is_aktif' => true]);
        \App\Models\HimaFiturSetting::create(['fitur_key' => 'lpj', 'fitur_label' => 'LPJ', 'is_aktif' => true]);
        \App\Models\HimaFiturSetting::clearCache();
    }

    private function createHimaUser(): User
    {
        $user = User::factory()->create([
            'name' => 'HIMA Sistem Informasi ITG',
            'jenis_ormawa' => 'hima',
            'prodi' => 'Sistem Informasi',
            'kode_prodi' => 'SI',
            'saldo' => 5000000,
        ]);
        $user->assignRole('ormawa');

        return $user;
    }

    private function createUkmUser(): User
    {
        $user = User::factory()->create([
            'name' => 'UKM Olahraga ITG',
            'jenis_ormawa' => 'ukm',
            'saldo' => 5000000,
        ]);
        $user->assignRole('ormawa');

        return $user;
    }

    public function test_prodi_and_dekanat_roles_exist_for_sotk_dua_kamar(): void
    {
        $this->assertDatabaseHas('roles', ['name' => 'prodi']);
        $this->assertDatabaseHas('roles', ['name' => 'dekanat']);
        $this->assertDatabaseHas('workflow_states', ['name' => 'prodi_review']);
        $this->assertDatabaseHas('workflow_states', ['name' => 'dekanat_review']);
    }

    public function test_hima_can_access_pengajuan_and_submits_to_prodi_sotk_dua_kamar(): void
    {
        $hima = $this->createHimaUser();

        // 1. Can view index and create form
        $this->actingAs($hima)->get(route('pengajuan.index'))->assertStatus(200);
        $this->actingAs($hima)->get(route('pengajuan.create'))->assertStatus(200);

        // 2. Draft submission goes to Kaprodi (prodi_review) under SOTK Dua Kamar
        $draftState = WorkflowState::where('name', WorkflowState::DRAFT)->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $hima->id,
            'nama_kegiatan' => 'Kegiatan Non-Akademik HIMA Fest',
            'dana_diajukan' => 1500000,
            'tanggal_pengajuan' => now()->toDateString(),
            'workflow_state_id' => $draftState->id,
        ]);

        $response = $this->actingAs($hima)->post(route('pengajuan.ajukan', $pengajuan));
        $response->assertRedirect(route('pengajuan.index'));
        $response->assertSessionHas('success', 'Pengajuan izin kegiatan HIMA berhasil dikirim ke Kaprodi (SOTK Dua Kamar).');

        $pengajuan->refresh();
        $this->assertEquals(WorkflowState::PRODI_REVIEW, $pengajuan->state->name);
    }

    public function test_hima_can_access_lpj_generator_and_lpj_monitoring(): void
    {
        $hima = $this->createHimaUser();

        $this->actingAs($hima)->get(route('generator.lpj.create'))->assertStatus(200);
        $this->actingAs($hima)->get(route('lpj.index'))->assertStatus(200);
    }

    public function test_hima_is_blocked_from_sarpras_features(): void
    {
        $hima = $this->createHimaUser();

        // Peminjaman Ruangan
        $this->actingAs($hima)->get(route('peminjaman.tempat.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->get(route('peminjaman.tempat.create'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->post(route('peminjaman.tempat.store'), [])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        // Peminjaman Barang
        $this->actingAs($hima)->get(route('peminjaman.barang.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->get(route('peminjaman.barang.create'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->post(route('peminjaman.barang.store'), [])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_hima_is_blocked_from_program_kerja(): void
    {
        $hima = $this->createHimaUser();

        $this->actingAs($hima)->get(route('proker.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->get(route('proker.create'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->post(route('proker.store'), [
            'nama_proker' => 'Proker HIMA',
            'deskripsi' => 'Deskripsi',
            'rencana_pelaksanaan' => now()->addDays(10)->toDateString(),
        ])->assertRedirect(route('dashboard'))->assertSessionHas('error');
    }

    public function test_hima_is_blocked_from_pelaporan_prestasi(): void
    {
        $hima = $this->createHimaUser();

        $this->actingAs($hima)->get(route('prestasi.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->get(route('prestasi.create'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($hima)->post(route('prestasi.store'), [])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_hima_is_blocked_from_general_letters(): void
    {
        $hima = $this->createHimaUser();

        $this->actingAs($hima)->get(route('generator.create'))
            ->assertRedirect(route('pengajuan.create'));

        $this->actingAs($hima)->get(route('generator.letters.create'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_ukm_still_has_access_to_sarpras_proker_and_prestasi(): void
    {
        $ukm = $this->createUkmUser();

        $this->actingAs($ukm)->get(route('peminjaman.tempat.index'))->assertStatus(200);
        $this->actingAs($ukm)->get(route('peminjaman.barang.index'))->assertStatus(200);
        $this->actingAs($ukm)->get(route('proker.index'))->assertStatus(200);
        $this->actingAs($ukm)->get(route('prestasi.index'))->assertStatus(200);
    }
}

