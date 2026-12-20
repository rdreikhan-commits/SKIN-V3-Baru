<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileDataController extends Controller
{
    public function update(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'nama_kop' => 'nullable|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:20',
            'prodi' => 'nullable|string|max:255',
            'website' => 'nullable|string|max:255',
            'email_kop' => 'nullable|string|max:255',
            'periode_kepengurusan' => 'nullable|string|max:100',
            'nama_ketua' => 'nullable|string|max:255',
            'nim_ketua' => 'nullable|string|max:50',
            'nama_sekretaris' => 'nullable|string|max:255',
            'nim_sekretaris' => 'nullable|string|max:50',
            'nama_bendahara' => 'nullable|string|max:255',
            'nim_bendahara' => 'nullable|string|max:50',
            'foto_profil' => 'nullable|image|max:2048',
            'logo_ormawa' => 'nullable|image|max:2048',
        ]);

        $data = $request->only([
            'nama_kop',
            'alamat', 'telepon',
            'prodi', 'website', 'email_kop', 'periode_kepengurusan',
            'nama_ketua', 'nim_ketua',
            'nama_sekretaris', 'nim_sekretaris',
            'nama_bendahara', 'nim_bendahara',
        ]);

        // Handle file uploads
        $files = ['foto_profil', 'logo_ormawa'];
        
        foreach ($files as $file) {
            if ($request->hasFile($file)) {
                // Hapus file lama jika ada
                if ($user->$file && Storage::disk('public')->exists($user->$file)) {
                    Storage::disk('public')->delete($user->$file);
                }
                
                $data[$file] = $request->file($file)->store('profil', 'public');
            }
        }

        // Jika upload logo_ormawa tetapi belum punya foto_profil, sinkronkan demi kompatibilitas
        if (isset($data['logo_ormawa']) && empty($user->foto_profil) && !isset($data['foto_profil'])) {
            $data['foto_profil'] = $data['logo_ormawa'];
        }

        $user->update($data);

        // Sinkronkan identitas & NIDN pimpinan tingkat institut ke tabel Konfigurasi jika diisi di profil
        $roleName = $user->roles->first()?->name;
        if (in_array($roleName, ['wr3', 'bkhm', 'bendahara'], true)) {
            $prefix = $roleName;
            if (! empty($data['nama_ketua'])) {
                \App\Models\Konfigurasi::updateOrCreate(
                    ['nama_konfigurasi' => "{$prefix}_nama"],
                    ['nilai_konfigurasi' => $data['nama_ketua']]
                );
            }
            if (! empty($data['nim_ketua'])) {
                \App\Models\Konfigurasi::updateOrCreate(
                    ['nama_konfigurasi' => "{$prefix}_nidn"],
                    ['nilai_konfigurasi' => $data['nim_ketua']]
                );
            }
        }

        return redirect()->back()->with('status', 'profile-data-updated');
    }
}
