<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $lpjSubmittedId = DB::table('workflow_states')->where('name', 'lpj_submitted')->value('id');
        $lpjWr3ReviewId = DB::table('workflow_states')->where('name', 'lpj_wr3_review')->value('id');
        $completedId = DB::table('workflow_states')->where('name', 'completed')->value('id');
        $fundsDisbursedId = DB::table('workflow_states')->where('name', 'funds_disbursed')->value('id');

        // 1. Hapus transisi lama BKHM -> WR3 serta antrean verifikasi/revisi WR3 untuk LPJ Non-HIMA
        if ($lpjSubmittedId && $lpjWr3ReviewId) {
            DB::table('workflow_transitions')
                ->where('from_state_id', $lpjSubmittedId)
                ->where('to_state_id', $lpjWr3ReviewId)
                ->where('required_role', 'bkhm')
                ->delete();
        }

        if ($lpjWr3ReviewId) {
            DB::table('workflow_transitions')
                ->where('from_state_id', $lpjWr3ReviewId)
                ->where('required_role', 'wr3')
                ->delete();
        }

        // 2. Pastikan BKHM langsung mengesahkan LPJ Non-HIMA (BEM, BPM, UKM) ke completed (info otomatis ke WR3)
        if ($lpjSubmittedId && $completedId) {
            $exists = DB::table('workflow_transitions')
                ->where('from_state_id', $lpjSubmittedId)
                ->where('to_state_id', $completedId)
                ->where('required_role', 'bkhm')
                ->exists();

            if (! $exists) {
                DB::table('workflow_transitions')->insert([
                    'from_state_id' => $lpjSubmittedId,
                    'to_state_id' => $completedId,
                    'action_label' => 'Setujui & Sahkan LPJ (Info WR3)',
                    'required_role' => 'bkhm',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $lpjSubmittedId = DB::table('workflow_states')->where('name', 'lpj_submitted')->value('id');
        $lpjWr3ReviewId = DB::table('workflow_states')->where('name', 'lpj_wr3_review')->value('id');
        $completedId = DB::table('workflow_states')->where('name', 'completed')->value('id');
        $fundsDisbursedId = DB::table('workflow_states')->where('name', 'funds_disbursed')->value('id');

        if ($lpjSubmittedId && $completedId) {
            DB::table('workflow_transitions')
                ->where('from_state_id', $lpjSubmittedId)
                ->where('to_state_id', $completedId)
                ->where('required_role', 'bkhm')
                ->delete();
        }

        if ($lpjSubmittedId && $lpjWr3ReviewId) {
            DB::table('workflow_transitions')->insert([
                'from_state_id' => $lpjSubmittedId,
                'to_state_id' => $lpjWr3ReviewId,
                'action_label' => 'Setujui LPJ',
                'required_role' => 'bkhm',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($lpjWr3ReviewId && $completedId) {
            DB::table('workflow_transitions')->insert([
                'from_state_id' => $lpjWr3ReviewId,
                'to_state_id' => $completedId,
                'action_label' => 'Verifikasi LPJ',
                'required_role' => 'wr3',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($lpjWr3ReviewId && $fundsDisbursedId) {
            DB::table('workflow_transitions')->insert([
                'from_state_id' => $lpjWr3ReviewId,
                'to_state_id' => $fundsDisbursedId,
                'action_label' => 'Revisi LPJ',
                'required_role' => 'wr3',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
