<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $lpjWr3ReviewId = DB::table('workflow_states')->where('name', 'lpj_wr3_review')->value('id');
        $completedId = DB::table('workflow_states')->where('name', 'completed')->value('id');

        if (! $lpjWr3ReviewId || ! $completedId) {
            return;
        }

        $stuckPengajuans = DB::table('pengajuan')
            ->where('workflow_state_id', $lpjWr3ReviewId)
            ->get(['id', 'user_id']);

        if ($stuckPengajuans->isEmpty()) {
            return;
        }

        DB::table('pengajuan')
            ->where('workflow_state_id', $lpjWr3ReviewId)
            ->update([
                'workflow_state_id' => $completedId,
                'evaluasi_termin_ok' => true,
                'updated_at' => now(),
            ]);

        foreach ($stuckPengajuans as $row) {
            DB::table('histori_status')->insert([
                'pengajuan_id' => $row->id,
                'user_id' => $row->user_id,
                'workflow_state_id' => $completedId,
                'catatan' => 'Diselesaikan otomatis oleh penyesuaian alur: verifikasi LPJ Non-HIMA (BEM/BPM/UKM) berhenti di BKHM dengan pemberitahuan ke WR3.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan status selesai agar tidak mengunci kembali pengajuan berikutnya.
    }
};
