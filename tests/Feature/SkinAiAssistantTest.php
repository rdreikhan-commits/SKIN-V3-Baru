<?php

namespace Tests\Feature;

use App\Models\Pengajuan;
use App\Models\User;
use App\Models\WorkflowState;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SkinAiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(WorkflowSeeder::class);
        Storage::fake('local');
    }

    private function makeUser(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'saldo' => 4000000,
            'saldo_awal' => 5000000,
            'status_akun' => 'aktif',
        ], $attrs));
        $user->assignRole($role);
        return $user;
    }

    public function test_widget_ai_tampil_di_dashboard_dan_chat_built_in_berjalan_sesuai_peran(): void
    {
        $wr3 = $this->makeUser('wr3', ['saldo' => 0, 'saldo_awal' => 0]);
        $satgas = $this->makeUser('satgas_ppks', ['saldo' => 0, 'saldo_awal' => 0]);
        $hima = $this->makeUser('ormawa', ['name' => 'HIMASI ITG', 'jenis_ormawa' => 'hima', 'prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI']);

        // Dashboard WR3 & HIMA menampilkan tombol widget AI
        $this->actingAs($wr3)->get(route('dashboard'))->assertOk()->assertSee('Tanya AI SKIN');
        $this->actingAs($hima)->get(route('dashboard'))->assertOk()->assertSee('Tanya AI SKIN');

        // WR3 menanyakan ringkasan saldo kas
        $this->actingAs($wr3)->postJson(route('ai.chat'), ['question' => 'Ringkasan saldo kas ormawa'])
            ->assertOk()
            ->assertJsonPath('provider_used', 'built_in')
            ->assertJsonFragment(['provider_used' => 'built_in'])
            ->assertSee('5.000.000');

        // Satgas PPKPT tidak boleh menerima data nominal saldo/anggaran lewat AI
        $resSatgas = $this->actingAs($satgas)->postJson(route('ai.chat'), ['question' => 'Berapa saldo dan dana ormawa?']);
        $resSatgas->assertOk();
        $this->assertStringContainsString('tidak ditampilkan', $resSatgas->json('reply'));
        $this->assertStringNotContainsString('4.000.000', $resSatgas->json('reply'));
    }

    public function test_ai_fallback_ke_built_in_saat_ollama_eksternal_tidak_tersedia(): void
    {
        config()->set('services.skin_ai.provider', 'ollama');
        config()->set('services.skin_ai.base_url', 'http://127.0.0.1:19999');

        Http::fake([
            '127.0.0.1:19999/*' => Http::response(null, 503),
        ]);

        $ormawa = $this->makeUser('ormawa', ['name' => 'UKM Musik']);
        $res = $this->actingAs($ormawa)->postJson(route('ai.chat'), ['question' => 'Jelaskan bedanya R1 dan R2']);
        $res->assertOk();
        $this->assertEquals('built_in', $res->json('provider_used'));
        $this->assertStringContainsString('R1', $res->json('reply'));
    }

    public function test_ai_satgas_suggest_menganalisa_deskripsi_kegiatan_dan_lewat_risk_engine(): void
    {
        $ormawa = $this->makeUser('ormawa');

        $r4 = $this->actingAs($ormawa)->postJson(route('ai.satgas-suggest'), [
            'description' => 'Makrab HIMASI menginap 2 hari di villa luar kota Garut naik bus',
        ]);
        $r4->assertOk()
            ->assertJsonPath('preset', 'r4')
            ->assertJsonPath('menginap', 'ya')
            ->assertJsonPath('estimated_category', 'R4');

        $r1 = $this->actingAs($ormawa)->postJson(route('ai.satgas-suggest'), [
            'description' => 'Seminar teknologi informasi di aula dalam kampus jam kerja',
        ]);
        $r1->assertOk()
            ->assertJsonPath('preset', 'r1')
            ->assertJsonPath('menginap', 'tidak')
            ->assertJsonPath('estimated_category', 'R1');
    }

    public function test_ai_ringkas_verifikator_patuhi_isolasi_prodi_dan_privasi_anggaran_satgas(): void
    {
        $prodiSi = $this->makeUser('prodi', ['prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI', 'fakultas' => 'Fakultas Ilmu Komputer']);
        $prodiAr = $this->makeUser('prodi', ['prodi' => 'Arsitektur', 'kode_prodi' => 'AR', 'fakultas' => 'Fakultas Teknik Perencanaan']);
        $satgas = $this->makeUser('satgas_ppks');
        $himaSi = $this->makeUser('ormawa', ['name' => 'HIMASI ITG', 'jenis_ormawa' => 'hima', 'prodi' => 'Sistem Informasi', 'kode_prodi' => 'SI']);

        $this->actingAs($himaSi)->post(route('pengajuan.store'), [
            'jenis_pengajuan' => 'kegiatan',
            'nama_kegiatan' => 'Kemah Bakti HIMASI',
            'dana_diajukan' => 2750000,
            'tanggal_pengajuan' => now()->toDateString(),
            'file_proposal' => UploadedFile::fake()->create('kemah.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::where('nama_kegiatan', 'Kemah Bakti HIMASI')->firstOrFail();

        // Prodi Arsitektur dilarang mengakses ringkasan AI milik HIMA Sistem Informasi
        $this->actingAs($prodiAr)->postJson(route('ai.verifikasi.ringkas', $pengajuan))->assertForbidden();

        // Prodi SI mendapat ringkasan termasuk informasi nominal pengajuan
        $resProdi = $this->actingAs($prodiSi)->postJson(route('ai.verifikasi.ringkas', $pengajuan));
        $resProdi->assertOk();
        $this->assertStringContainsString('2.750.000', $resProdi->json('summary'));

        // Satgas PPKPT mendapat ringkasan fokus keselamatan TANPA nominal dana
        $resSatgas = $this->actingAs($satgas)->postJson(route('ai.verifikasi.ringkas', $pengajuan));
        $resSatgas->assertOk();
        $this->assertStringNotContainsString('2.750.000', $resSatgas->json('summary'));
        $this->assertStringContainsString('Fokus Satgas PPKPT', $resSatgas->json('summary'));
    }
}
