<?php

use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $dekanatReview = WorkflowState::where('name', WorkflowState::DEKANAT_REVIEW)->first();
        $ppksReview = WorkflowState::where('name', WorkflowState::PPKS_REVIEW)->first();
        $toTreasurer = WorkflowState::where('name', WorkflowState::TO_TREASURER)->first();
        $wr3Approved = WorkflowState::where('name', WorkflowState::WR3_APPROVED)->first();

        if ($dekanatReview && $toTreasurer) {
            WorkflowTransition::firstOrCreate([
                'from_state_id' => $dekanatReview->id,
                'to_state_id' => $toTreasurer->id,
                'required_role' => 'dekanat',
            ], [
                'action_label' => 'Setujui & Teruskan ke Bendahara (Info BKHM & WR3)',
            ]);
        }

        if ($dekanatReview && $wr3Approved) {
            WorkflowTransition::firstOrCreate([
                'from_state_id' => $dekanatReview->id,
                'to_state_id' => $wr3Approved->id,
                'required_role' => 'dekanat',
            ], [
                'action_label' => 'Setujui & Sahkan Izin Kegiatan (Info BKHM & WR3)',
            ]);
        }

        if ($ppksReview && $toTreasurer) {
            WorkflowTransition::firstOrCreate([
                'from_state_id' => $ppksReview->id,
                'to_state_id' => $toTreasurer->id,
                'required_role' => 'satgas_ppks',
            ], [
                'action_label' => 'Sahkan Rekomendasi & Teruskan ke Bendahara (HIMA)',
            ]);
        }

        if ($ppksReview && $wr3Approved) {
            WorkflowTransition::firstOrCreate([
                'from_state_id' => $ppksReview->id,
                'to_state_id' => $wr3Approved->id,
                'required_role' => 'satgas_ppks',
            ], [
                'action_label' => 'Sahkan Rekomendasi Izin HIMA',
            ]);
        }
    }

    public function down(): void
    {
        $dekanatReview = WorkflowState::where('name', WorkflowState::DEKANAT_REVIEW)->first();
        $ppksReview = WorkflowState::where('name', WorkflowState::PPKS_REVIEW)->first();
        $toTreasurer = WorkflowState::where('name', WorkflowState::TO_TREASURER)->first();
        $wr3Approved = WorkflowState::where('name', WorkflowState::WR3_APPROVED)->first();

        if ($dekanatReview && $toTreasurer) {
            WorkflowTransition::where('from_state_id', $dekanatReview->id)
                ->where('to_state_id', $toTreasurer->id)
                ->where('required_role', 'dekanat')
                ->delete();
        }
        if ($dekanatReview && $wr3Approved) {
            WorkflowTransition::where('from_state_id', $dekanatReview->id)
                ->where('to_state_id', $wr3Approved->id)
                ->where('required_role', 'dekanat')
                ->delete();
        }
        if ($ppksReview && $toTreasurer) {
            WorkflowTransition::where('from_state_id', $ppksReview->id)
                ->where('to_state_id', $toTreasurer->id)
                ->where('required_role', 'satgas_ppks')
                ->delete();
        }
        if ($ppksReview && $wr3Approved) {
            WorkflowTransition::where('from_state_id', $ppksReview->id)
                ->where('to_state_id', $wr3Approved->id)
                ->where('required_role', 'satgas_ppks')
                ->delete();
        }
    }
};
