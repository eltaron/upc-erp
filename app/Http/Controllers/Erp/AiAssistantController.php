<?php

namespace App\Http\Controllers\Erp;

use App\Ai\ArabicAssistant;
use App\Http\Controllers\Controller;
use App\Models\AiQuery;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Sprint 17 — Arabic AI assistant endpoints. */
class AiAssistantController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('ai-assistant') && ! $tenant->entitledTo('dashboard')) {
            abort(403, tr('المساعد الذكي غير مشمول في خطة الاشتراك', 'AI assistant is not included in your plan'));
        }
    }

    public function ask(Request $request, ArabicAssistant $assistant): JsonResponse
    {
        $this->guard();
        $data = $request->validate(['question' => 'required|string|max:500']);

        return response()->json($assistant->ask($data['question'], $request->user()));
    }

    public function history(Request $request): JsonResponse
    {
        $this->guard();

        return response()->json(['data' => AiQuery::query()
            ->where('user_id', $request->user()->id)->orderByDesc('id')->limit(50)->get()
            ->map(fn ($q) => ['question' => $q->question, 'answer' => $q->answer,
                'intent' => $q->intent, 'provider' => $q->provider,
                'at' => $q->created_at?->toIso8601String()])->values()]);
    }
}
