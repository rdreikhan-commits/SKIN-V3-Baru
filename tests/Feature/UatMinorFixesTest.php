<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\ProposalOtomatis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UatMinorFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('db:seed', ['--class' => 'RolePermissionSeeder', '--force' => true]);
        Artisan::call('db:seed', ['--class' => 'WorkflowSeeder', '--force' => true]);
    }

    private function createUserWithRole(string $roleName, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge(['saldo' => 10000000], $overrides));
        $user->assignRole($roleName);

        return $user;
    }

    public function test_verifikator_tidak_melihat_tombol_tambah_dokumen_di_arsip_dan_tetap_bisa_membuka_dokumen(): void
    {
        $ormawa = $this->createUserWithRole('ormawa', ['name' => 'HIMATIF ITG']);
        $wr3 = $this->createUserWithRole('wr3', ['name' => 'Wakil Rektor III']);
        $bkhm = $this->createUserWithRole('bkhm', ['name' => 'Kepala BKHM']);

        $proposal = ProposalOtomatis::create([
            'user_id' => $ormawa->id,
            'nama_kegiatan' => 'Workshop Keamanan Jaringan',
            'latar_belakang' => 'Latar belakang',
            'tujuan' => 'Tujuan',
            'sasaran' => 'Mahasiswa',
            'penutup' => 'Penutup',
            'status' => 'siap_cetak',
        ]);

        $letter = Letter::create([
            'user_id' => $ormawa->id,
            'type' => 'undangan',
            'nomor_surat' => '001/HIMATIF/XII/2026',
            'perihal' => 'Undangan Pembukaan Workshop',
            'content' => 'Isi undangan resmi.',
            'metadata' => ['tujuan' => 'Wakil Rektor III'],
        ]);

        $lpj = Letter::create([
            'user_id' => $ormawa->id,
            'proposal_otomatis_id' => $proposal->id,
            'type' => 'lpj',
            'perihal' => 'Laporan Pertanggungjawaban (LPJ) - Workshop Keamanan Jaringan',
            'content' => json_encode(['tujuan_kegiatan' => 'Tujuan LPJ']),
            'metadata' => ['proposal_id' => $proposal->id],
        ]);

        foreach ([$wr3, $bkhm] as $verifikator) {
            $resArchive = $this->actingAs($verifikator)->get(route('archive.index'));
            $resArchive->assertOk();
            $resArchive->assertDontSee('+ Buat Proposal');
            $resArchive->assertDontSee('+ Buat Surat');
            $resArchive->assertDontSee('Buat LPJ');
            $resArchive->assertDontSee(route('generator.create'));
            $resArchive->assertDontSee(route('generator.letters.create'));

            // Rute lihat & unduh PDF tetap harus bisa diakses WR3 dan BKHM
            $this->actingAs($verifikator)->get(route('generator.letters.show', $letter))->assertOk();
            $this->actingAs($verifikator)->get(route('generator.letters.pdf', $letter))->assertOk();
            $this->actingAs($verifikator)->get(route('generator.lpj.show', $lpj))->assertOk();
            $this->actingAs($verifikator)->get(route('generator.lpj.pdf', $lpj))->assertOk();
        }

        // Pengaju (Ormawa) tetap melihat tombol buat proposal dan buat surat
        $resOrmawa = $this->actingAs($ormawa)->get(route('archive.index'));
        $resOrmawa->assertOk();
        $resOrmawa->assertSee('+ Buat Proposal');
        $resOrmawa->assertSee('+ Buat Surat');
    }

    public function test_verifikator_tidak_melihat_tombol_dan_ditolak_saat_mengakses_input_prestasi(): void
    {
        Storage::fake('local');

        $wr3 = $this->createUserWithRole('wr3');
        $bkhm = $this->createUserWithRole('bkhm');
        $admin = $this->createUserWithRole('admin');
        $ormawa = $this->createUserWithRole('ormawa');
        $mahasiswa = $this->createUserWithRole('mahasiswa');

        foreach ([$wr3, $bkhm, $admin] as $verifikator) {
            $resIndex = $this->actingAs($verifikator)->get(route('prestasi.index'));
            $resIndex->assertOk();
            $resIndex->assertDontSee('+ Laporkan Prestasi');
            $resIndex->assertDontSee(route('prestasi.create'));

            $this->actingAs($verifikator)->get(route('prestasi.create'))->assertForbidden();
            $this->actingAs($verifikator)->post(route('prestasi.store'), [
                'nama_kegiatan' => 'Lomba Uji',
                'tingkat' => 'Nasional',
                'afiliasi' => 'individu',
                'file_bukti' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
            ])->assertForbidden();
        }

        foreach ([$ormawa, $mahasiswa] as $pengaju) {
            $resIndex = $this->actingAs($pengaju)->get(route('prestasi.index'));
            $resIndex->assertOk();
            $resIndex->assertSee('+ Laporkan Prestasi');
            $resIndex->assertSee(route('prestasi.create'));

            $this->actingAs($pengaju)->get(route('prestasi.create'))->assertOk();
        }
    }

    public function test_panduan_alur_tampil_seragam_di_portal_publik_dan_semua_role(): void
    {
        $publicRes = $this->get(route('layanan.index'));
        $publicRes->assertOk();
        $publicRes->assertSee('Panduan Alur');
        $publicRes->assertSee('open-panduan-modal');
        $publicRes->assertSee('Layanan Mandiri Mahasiswa Tanpa Login');

        foreach (['ormawa', 'mahasiswa', 'bem', 'bpm', 'satgas_ppks', 'bkhm', 'wr3', 'bendahara', 'sarpras', 'admin'] as $role) {
            $user = $this->createUserWithRole($role);
            $res = $this->actingAs($user)->get(route('dashboard'));
            $res->assertOk();
            $res->assertSee('Panduan Alur');
            $res->assertSee('open-panduan-modal');
        }
    }

    public function test_atribusi_pembimbing_hki_itg_tampil_di_modal_tentang_sistem(): void
    {
        $ormawa = $this->createUserWithRole('ormawa');

        foreach ([$this->get(route('layanan.index')), $this->actingAs($ormawa)->get(route('dashboard'))] as $response) {
            $response->assertOk();
            $response->assertSee('Yosep Septiana, S.Kom., M.Kom.');
            $response->assertSee('0408099001');
            $response->assertSee('Wakil Rektor II');
            $response->assertSee('Encep Jianul Hayat, S.T., M.T.');
            $response->assertSee('0401019004');
            $response->assertSee('Kepala BKHM');
        }
    }
}
