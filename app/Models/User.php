<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'username', 'status_akun', 'jenis_ormawa', 'kode_prodi', 'fakultas', 'saldo', 'saldo_awal', 'file_sk', 'nomor_sk', 'tanggal_sk', 'foto_profil', 'logo_ormawa', 'nama_ketua', 'nim_ketua', 'nama_sekretaris', 'nim_sekretaris', 'nama_bendahara', 'nim_bendahara', 'ttd_ketua', 'ttd_sekretaris', 'ttd_bendahara', 'alamat', 'telepon', 'prodi', 'website', 'periode_kepengurusan', 'nama_kop', 'email_kop'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_sk' => 'date',
        ];
    }

    public function pengajuans() { return $this->hasMany(Pengajuan::class, 'user_id'); }

    public function saldoHistori()
    {
        return $this->hasMany(SaldoHistori::class);
    }

    /**
     * UI-011: notifikasi in-app milik pengguna.
     */
    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function perubahanSaldo()
    {
        return $this->hasMany(SaldoHistori::class, 'actor_id');
    }

    /**
     * Q-SAR-04: apakah organisasi ini HIMA (di bawah program studi) sehingga
     * peminjaman fasilitasnya memerlukan persetujuan Prodi (di luar sistem).
     */
    public function isHima(): bool
    {
        if ($this->jenis_ormawa === 'hima') {
            return true;
        }

        return $this->hasRole('ormawa') && preg_match('/\bHIMA/i', $this->name ?? '') === 1;
    }

    public function effectiveKodeProdi(): ?string
    {
        return \App\Data\FakultasProdiConfig::resolveProdiKode($this->kode_prodi, $this->prodi);
    }

    public function effectiveProdi(): ?string
    {
        $data = \App\Data\FakultasProdiConfig::resolveProdiData($this->kode_prodi, $this->prodi);
        return $data['nama'] ?? ($this->prodi ?: null);
    }

    public function effectiveFakultas(): ?string
    {
        return \App\Data\FakultasProdiConfig::resolveFakultas($this->kode_prodi, $this->prodi, $this->fakultas);
    }

    /**
     * Cek apakah user Kaprodi ini membawahi user/HIMA pemilik pengajuan.
     */
    public function matchesProdiUser(?User $owner): bool
    {
        if (! $this->kode_prodi && ! $this->prodi) {
            return true;
        }

        if (! $owner) {
            return false;
        }

        $myKode = $this->effectiveKodeProdi();
        $ownerKode = $owner->effectiveKodeProdi();
        if ($myKode && $ownerKode) {
            return strcasecmp($myKode, $ownerKode) === 0;
        }

        return ($this->kode_prodi && strcasecmp((string) $this->kode_prodi, (string) $owner->kode_prodi) === 0)
            || ($this->prodi && strcasecmp((string) $this->prodi, (string) $owner->prodi) === 0);
    }

    /**
     * Cek apakah user Dekanat Fakultas ini membawahi user/HIMA pemilik pengajuan.
     */
    public function matchesDekanatUser(?User $owner): bool
    {
        $myFakultas = \App\Data\FakultasProdiConfig::normalizeFakultas($this->fakultas);
        if (! $myFakultas) {
            return true;
        }

        if (! $owner) {
            return false;
        }

        $ownerFakultas = $owner->effectiveFakultas();
        return $ownerFakultas !== null && strcasecmp($myFakultas, $ownerFakultas) === 0;
    }

    public function suratPeringatans()
    {
        return $this->hasMany(SuratPeringatan::class, 'target_user_id');
    }

    public function letters()
    {
        return $this->hasMany(Letter::class, 'user_id');
    }

    public function skLetter()
    {
        return $this->hasOne(Letter::class, 'user_id')->where('type', 'sk_kepengurusan')->latestOfMany();
    }

    /**
     * Memeriksa apakah user memiliki avatar kustom (logo ormawa, foto profil, atau logo resmi institusi).
     */
    public function hasCustomAvatar(): bool
    {
        $path = $this->logo_ormawa ?: $this->foto_profil;
        if (!empty($path)) {
            return true;
        }

        return in_array($this->username, ['bkhm', 'admin', 'wr3', 'bendahara', 'sarpras']) || $this->hasAnyRole(['prodi', 'dekanat', 'satgas_ppks']);
    }

    /**
     * Mendapatkan URL avatar / logo user, memprioritaskan logo_ormawa lalu foto_profil.
     */
    public function getAvatarUrlAttribute(): string
    {
        $path = $this->logo_ormawa ?: $this->foto_profil;

        if ($path) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path) || file_exists(public_path('storage/' . $path))) {
                return asset('storage/' . $path);
            }
            if (file_exists(public_path('images/' . $path))) {
                return asset('images/' . $path);
            }
        }

        // Fallback institusi kampus resmi ke logo ITG
        if ((in_array($this->username, ['bkhm', 'admin', 'wr3', 'bendahara', 'sarpras']) || $this->hasAnyRole(['prodi', 'dekanat', 'satgas_ppks'])) && file_exists(public_path('images/logo_itg.png'))) {
            return asset('images/logo_itg.png');
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name ?? 'User') . '&background=EFF6FF&color=1E40AF&bold=true';
    }
}
