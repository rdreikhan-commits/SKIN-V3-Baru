<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('workflow_states') || ! DB::getSchemaBuilder()->hasTable('workflow_transitions')) {
            return;
        }

        // Seed state baru untuk jalur LPJ HIMA (Kaprodi -> Dekanat) hanya bila state dasar sudah ada
        if (DB::table('workflow_states')->where('name', 'funds_disbursed')->exists()) {
            $states = [
                ['name' => 'lpj_prodi_review', 'label' => 'Verifikasi LPJ Kaprodi', 'order_num' => 12, 'pic_role' => 'Ketua Program Studi', 'pic_contact' => 'Kaprodi Terkait'],
                ['name' => 'lpj_dekanat_review', 'label' => 'Verifikasi LPJ Dekanat', 'order_num' => 13, 'pic_role' => 'Dekanat Fakultas', 'pic_contact' => 'Dekan / Wakil Dekan'],
            ];

            foreach ($states as $s) {
                if (! DB::table('workflow_states')->where('name', $s['name'])->exists()) {
                    DB::table('workflow_states')->insert(array_merge($s, ['created_at' => now(), 'updated_at' => now()]));
                }
            }

            $transitions = [
                ['from' => 'funds_disbursed', 'to' => 'lpj_prodi_review', 'label' => 'Kirim LPJ ke Prodi', 'role' => 'ormawa'],
                ['from' => 'wr3_approved', 'to' => 'lpj_prodi_review', 'label' => 'Kirim LPJ ke Prodi', 'role' => 'ormawa'],
                ['from' => 'lpj_prodi_review', 'to' => 'lpj_dekanat_review', 'label' => 'Setujui & Teruskan LPJ ke Dekanat', 'role' => 'prodi'],
                ['from' => 'lpj_prodi_review', 'to' => 'funds_disbursed', 'label' => 'Revisi LPJ', 'role' => 'prodi'],
                ['from' => 'lpj_dekanat_review', 'to' => 'completed', 'label' => 'Sahkan LPJ HIMA', 'role' => 'dekanat'],
                ['from' => 'lpj_dekanat_review', 'to' => 'funds_disbursed', 'label' => 'Revisi LPJ', 'role' => 'dekanat'],
            ];

            foreach ($transitions as $tr) {
                $fromId = DB::table('workflow_states')->where('name', $tr['from'])->value('id');
                $toId = DB::table('workflow_states')->where('name', $tr['to'])->value('id');
                if ($fromId && $toId) {
                    $exists = DB::table('workflow_transitions')
                        ->where('from_state_id', $fromId)
                        ->where('to_state_id', $toId)
                        ->where('required_role', $tr['role'])
                        ->exists();
                    if (! $exists) {
                        DB::table('workflow_transitions')->insert([
                            'from_state_id' => $fromId,
                            'to_state_id' => $toId,
                            'action_label' => $tr['label'],
                            'required_role' => $tr['role'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Pertahankan integritas data historis workflow saat rollback
    }
};
