<?php

namespace App\Services;

use App\Mail\NotifikasiMail;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * FR-022 / FR-025: notifikasi in-app + email institusi.
 *
 * Catatan desain (deviasi terdokumentasi): implementasi memakai tabel `notifikasi`
 * dan service ini (bukan Notifiable/`notifications` bawaan Laravel). Dipilih agar
 * konsisten dengan model Notifikasi & tampilan pusat notifikasi yang sudah ada.
 */
class NotifikasiService
{
    /**
     * FR-025: kirim notifikasi in-app + email institusi.
     * Kanal email institusi adalah kanal eksternal utama (Q-MHS-03);
     * riwayat tetap tersimpan di sistem.
     */
    public static function kirim(int $userId, string $pesan): void
    {
        $user = User::find($userId);
        if (! $user) {
            return;
        }

        // In-app
        Notifikasi::create([
            'user_id' => $user->id,
            'pesan' => $pesan,
            'status_baca' => 'belum',
        ]);

        // Email institusi (kanal eksternal utama, Q-MHS-03).
        if (! empty($user->email)) {
            try {
                Mail::to($user->email)->send(new NotifikasiMail($pesan));
            } catch (\Throwable $e) {
                // Jangan gagalkan alur utama bila pengiriman email bermasalah.
                Log::warning('Gagal mengirim email notifikasi: ' . $e->getMessage());
            }
        }
    }

    /**
     * Kirim ke banyak pengguna berdasarkan role tertentu.
     */
    public static function kirimKeRole(string $role, string $pesan): void
    {
        User::role($role)->get()->each(function (User $user) use ($pesan) {
            self::kirim($user->id, $pesan);
        });
    }

    /**
     * Kirim notifikasi ke Kaprodi yang membawahi user/HIMA pengusul tertentu.
     */
    public static function kirimKeProdiPengusul(User $pengusul, string $pesan): void
    {
        User::role('prodi')->get()
            ->filter(fn (User $u) => $u->matchesProdiUser($pengusul))
            ->each(fn (User $u) => self::kirim($u->id, $pesan));
    }

    /**
     * Kirim notifikasi terarah ke verifikator yang relevan dengan pengajuan ini
     * (khusus Prodi & Dekanat difilter sesuai Prodi/Fakultas pemilik pengajuan).
     */
    public static function kirimKeVerifikatorPengajuan(string $role, \App\Models\Pengajuan $pengajuan, string $pesan): void
    {
        $owner = $pengajuan->user;

        if ($role === 'prodi') {
            User::role('prodi')->get()
                ->filter(fn (User $u) => $u->matchesProdiUser($owner))
                ->each(fn (User $u) => self::kirim($u->id, $pesan));
            return;
        }

        if ($role === 'dekanat') {
            User::role('dekanat')->get()
                ->filter(fn (User $u) => $u->matchesDekanatUser($owner))
                ->each(fn (User $u) => self::kirim($u->id, $pesan));
            return;
        }

        self::kirimKeRole($role, $pesan);
    }

    /**
     * FR-022 §22 no.8: kirim ke seluruh pengguna (mis. pengumuman/regulasi baru).
     */
    public static function kirimKeSemua(string $pesan): void
    {
        User::query()->each(function (User $user) use ($pesan) {
            self::kirim($user->id, $pesan);
        });
    }
}
