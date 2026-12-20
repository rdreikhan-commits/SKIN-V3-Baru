<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Services\SkinAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiAssistantController extends Controller
{
    public function __construct(
        private SkinAiService $aiService
    ) {}

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:500',
        ]);

        return response()->json(
            $this->aiService->chat(Auth::user(), $validated['question'])
        );
    }

    public function suggestSatgas(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'description' => 'required|string|min:5|max:1500',
        ]);

        return response()->json(
            $this->aiService->suggestSatgasFromText($validated['description'])
        );
    }

    public function summarizePengajuan(Pengajuan $pengajuan): JsonResponse
    {
        $user = Auth::user();
        if (! $pengajuan->canBeAccessedBy($user)) {
            abort(403);
        }

        return response()->json(
            $this->aiService->summarizePengajuanForVerifikator($pengajuan, $user)
        );
    }
}
