<?php

namespace Database\Seeders;

use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use Illuminate\Database\Seeder;

class WorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $states = [
            ['name' => 'draft', 'label' => 'Draft', 'order_num' => 1, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Ketua Ormawa / Seskab'],
            ['name' => 'prodi_review', 'label' => 'Verifikasi Kaprodi (Pembina HIMA)', 'order_num' => 2, 'pic_role' => 'Ketua Program Studi', 'pic_contact' => 'Kaprodi Terkait'],
            ['name' => 'dekanat_review', 'label' => 'Verifikasi Dekanat', 'order_num' => 3, 'pic_role' => 'Dekanat Fakultas', 'pic_contact' => 'Dekan / Wakil Dekan'],
            ['name' => 'submitted', 'label' => 'Diajukan ke BEM', 'order_num' => 4, 'pic_role' => 'Pengurus BEM', 'pic_contact' => 'Divisi Administrasi BEM'],
            ['name' => 'bem_approved', 'label' => 'Verifikasi BPM', 'order_num' => 5, 'pic_role' => 'Pengurus BPM', 'pic_contact' => 'Komisi Pengawasan BPM'],
            ['name' => 'ppks_review', 'label' => 'Telaah & Rekomendasi Satgas PPKPT', 'order_num' => 6, 'pic_role' => 'Satgas PPKPT ITG', 'pic_contact' => 'Satgas PPKPT ITG'],
            ['name' => 'bpm_approved', 'label' => 'Verifikasi / Mengetahui BKHM', 'order_num' => 7, 'pic_role' => 'BKHM', 'pic_contact' => 'Kepala BKHM'],
            ['name' => 'bkhm_approved', 'label' => 'Persetujuan / Mengetahui WR III', 'order_num' => 8, 'pic_role' => 'Wakil Rektor III', 'pic_contact' => 'Kantor WR III'],
            ['name' => 'wr3_approved', 'label' => 'Disetujui WR III', 'order_num' => 9, 'pic_role' => 'BKHM (Tahap 2) / Bendahara', 'pic_contact' => 'Bagian Keuangan'],
            ['name' => 'to_treasurer', 'label' => 'Diajukan ke Bendahara', 'order_num' => 10, 'pic_role' => 'Bendahara Kampus', 'pic_contact' => 'Bagian Keuangan/Bendahara'],
            ['name' => 'funds_disbursed', 'label' => 'Dana Cair', 'order_num' => 11, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Pelaksana Kegiatan'],
            ['name' => 'lpj_prodi_review', 'label' => 'Verifikasi LPJ Kaprodi', 'order_num' => 12, 'pic_role' => 'Ketua Program Studi', 'pic_contact' => 'Kaprodi Terkait'],
            ['name' => 'lpj_dekanat_review', 'label' => 'Verifikasi LPJ Dekanat', 'order_num' => 13, 'pic_role' => 'Dekanat Fakultas', 'pic_contact' => 'Dekan / Wakil Dekan'],
            ['name' => 'lpj_submitted', 'label' => 'LPJ Diajukan', 'order_num' => 14, 'pic_role' => 'BKHM', 'pic_contact' => 'Kepala BKHM'],
            ['name' => 'lpj_wr3_review', 'label' => 'Verifikasi LPJ WR3', 'order_num' => 15, 'pic_role' => 'Wakil Rektor III', 'pic_contact' => 'Kantor WR III'],
            ['name' => 'completed', 'label' => 'Selesai', 'order_num' => 16, 'pic_role' => 'Sistem / Arsip', 'pic_contact' => 'Arsip Digital SKIN'],
            ['name' => 'cancelled', 'label' => 'Dibatalkan Pengaju', 'order_num' => 98, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Dibatalkan oleh Pengaju'],
            ['name' => 'rejected', 'label' => 'Ditolak', 'order_num' => 99, 'pic_role' => 'Ormawa Pengaju', 'pic_contact' => 'Lihat Catatan Kendala'],
        ];

        foreach ($states as $state) {
            WorkflowState::updateOrCreate(['name' => $state['name']], $state);
        }

        // Setup transitions
        $transitions = [
            // Pengaju Ormawa UKM -> BEM, HIMA (SOTK Dua Kamar) -> Prodi
            ['from' => 'draft', 'to' => 'submitted', 'label' => 'Ajukan', 'role' => 'ormawa'],
            ['from' => 'draft', 'to' => 'prodi_review', 'label' => 'Ajukan ke Prodi', 'role' => 'ormawa'],

            // Kaprodi (HIMA SOTK Dua Kamar)
            ['from' => 'prodi_review', 'to' => 'dekanat_review', 'label' => 'Setujui & Teruskan ke Dekanat', 'role' => 'prodi'],
            ['from' => 'prodi_review', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'prodi'],
            ['from' => 'prodi_review', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'prodi'],

            // Dekanat (HIMA SOTK Dua Kamar -> Satgas PPKPT bila R3/R4, atau langsung ke Bendahara / Izin Selesai + Info BKHM & WR3 bila R1/R2)
            ['from' => 'dekanat_review', 'to' => 'ppks_review', 'label' => 'Setujui (Teruskan ke Satgas PPKPT)', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'to_treasurer', 'label' => 'Setujui & Teruskan ke Bendahara (Info BKHM & WR3)', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'wr3_approved', 'label' => 'Setujui & Sahkan Izin Kegiatan (Info BKHM & WR3)', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'bpm_approved', 'label' => 'Setujui (Teruskan ke BKHM & WR3)', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'dekanat'],
            ['from' => 'dekanat_review', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'dekanat'],

            // Pengaju BEM: mulai dari BPM (lewati verifikasi BEM sendiri)
            ['from' => 'draft', 'to' => 'bem_approved', 'label' => 'Ajukan ke BPM', 'role' => 'bem'],

            // Pengaju BPM: ke Satgas PPKS (kegiatan) atau ke BKHM (non-kegiatan)
            ['from' => 'draft', 'to' => 'ppks_review', 'label' => 'Ajukan ke Satgas PPKS', 'role' => 'bpm'],
            ['from' => 'draft', 'to' => 'bpm_approved', 'label' => 'Ajukan ke BKHM', 'role' => 'bpm'],

            // BEM
            ['from' => 'submitted', 'to' => 'bem_approved', 'label' => 'Setujui', 'role' => 'bem'],
            ['from' => 'submitted', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'bem'],
            ['from' => 'submitted', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'bem'],
            
            // BPM: meneruskan ke Satgas PPKS (kegiatan) atau langsung ke BKHM (permohonan dana non-kegiatan)
            ['from' => 'bem_approved', 'to' => 'ppks_review', 'label' => 'Setujui (Teruskan ke Satgas PPKS)', 'role' => 'bpm'],
            ['from' => 'bem_approved', 'to' => 'bpm_approved', 'label' => 'Setujui (Langsung ke BKHM)', 'role' => 'bpm'],
            ['from' => 'bem_approved', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'bpm'],
            ['from' => 'bem_approved', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'bpm'],

            // Satgas PPKS: verifikasi dokumen izin & kepatuhan, lalu ke BKHM (UKM) atau langsung ke Bendahara/Izin (HIMA)
            ['from' => 'ppks_review', 'to' => 'bpm_approved', 'label' => 'Setujui Dokumen Izin', 'role' => 'satgas_ppks'],
            ['from' => 'ppks_review', 'to' => 'to_treasurer', 'label' => 'Sahkan Rekomendasi & Teruskan ke Bendahara (HIMA)', 'role' => 'satgas_ppks'],
            ['from' => 'ppks_review', 'to' => 'wr3_approved', 'label' => 'Sahkan Rekomendasi Izin HIMA', 'role' => 'satgas_ppks'],
            ['from' => 'ppks_review', 'to' => 'rejected', 'label' => 'Tolak Dokumen Izin', 'role' => 'satgas_ppks'],
            ['from' => 'ppks_review', 'to' => 'draft', 'label' => 'Revisi Dokumen Mitigasi', 'role' => 'satgas_ppks'],
            
            // BKHM
            ['from' => 'bpm_approved', 'to' => 'bkhm_approved', 'label' => 'Setujui', 'role' => 'bkhm'],
            ['from' => 'bpm_approved', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'bkhm'],
            ['from' => 'bpm_approved', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'bkhm'],
            
            // WR3
            ['from' => 'bkhm_approved', 'to' => 'wr3_approved', 'label' => 'Setujui', 'role' => 'wr3'],
            ['from' => 'bkhm_approved', 'to' => 'rejected', 'label' => 'Tolak', 'role' => 'wr3'],
            ['from' => 'bkhm_approved', 'to' => 'draft', 'label' => 'Revisi', 'role' => 'wr3'],
            
            // BKHM to Treasurer
            ['from' => 'wr3_approved', 'to' => 'to_treasurer', 'label' => 'Ajukan Pencairan', 'role' => 'bkhm'],
            
            // Treasurer
            ['from' => 'to_treasurer', 'to' => 'funds_disbursed', 'label' => 'Cairkan', 'role' => 'bendahara'],
            
            // Ormawa (Non-HIMA -> BKHM; HIMA -> Kaprodi -> Dekanat)
            ['from' => 'funds_disbursed', 'to' => 'lpj_submitted', 'label' => 'Kirim LPJ', 'role' => 'ormawa'],
            ['from' => 'funds_disbursed', 'to' => 'lpj_prodi_review', 'label' => 'Kirim LPJ ke Prodi', 'role' => 'ormawa'],
            ['from' => 'wr3_approved', 'to' => 'lpj_prodi_review', 'label' => 'Kirim LPJ ke Prodi', 'role' => 'ormawa'],

            // Kaprodi & Dekanat verifikasi LPJ HIMA -> Selesai
            ['from' => 'lpj_prodi_review', 'to' => 'lpj_dekanat_review', 'label' => 'Setujui & Teruskan LPJ ke Dekanat', 'role' => 'prodi'],
            ['from' => 'lpj_prodi_review', 'to' => 'funds_disbursed', 'label' => 'Revisi LPJ', 'role' => 'prodi'],
            ['from' => 'lpj_dekanat_review', 'to' => 'completed', 'label' => 'Sahkan LPJ HIMA', 'role' => 'dekanat'],
            ['from' => 'lpj_dekanat_review', 'to' => 'funds_disbursed', 'label' => 'Revisi LPJ', 'role' => 'dekanat'],

            // BKHM verifikasi LPJ -> diteruskan ke WR3
            ['from' => 'lpj_submitted', 'to' => 'lpj_wr3_review', 'label' => 'Setujui LPJ', 'role' => 'bkhm'],
            ['from' => 'lpj_submitted', 'to' => 'funds_disbursed', 'label' => 'Revisi LPJ', 'role' => 'bkhm'],

            // WR3 verifikasi LPJ -> selesai
            ['from' => 'lpj_wr3_review', 'to' => 'completed', 'label' => 'Verifikasi LPJ', 'role' => 'wr3'],
            ['from' => 'lpj_wr3_review', 'to' => 'funds_disbursed', 'label' => 'Revisi LPJ', 'role' => 'wr3'],
        ];

        foreach ($transitions as $transition) {
            $from = WorkflowState::where('name', $transition['from'])->first();
            $to = WorkflowState::where('name', $transition['to'])->first();
            
            if ($from && $to) {
                WorkflowTransition::firstOrCreate([
                    'from_state_id' => $from->id,
                    'to_state_id' => $to->id,
                    'action_label' => $transition['label'],
                    'required_role' => $transition['role']
                ]);
            }
        }
    }
}
