<?php

namespace App\Ai;

use Illuminate\Support\Facades\Http;

/** OpenAI-compatible chat-completions provider (config: saas.ai.*). */
class OpenAiCompatibleProvider implements LlmProvider
{
    public function available(): bool
    {
        return (string) config('saas.ai.api_key', '') !== '';
    }

    public function answer(string $question, array $facts, string $ruleAnswer): ?string
    {
        if (! $this->available()) {
            return null;
        }
        try {
            $response = Http::timeout(20)
                ->withToken((string) config('saas.ai.api_key'))
                ->post(rtrim((string) config('saas.ai.base_url', 'https://api.openai.com/v1'), '/').'/chat/completions', [
                    'model' => (string) config('saas.ai.model', 'gpt-4o-mini'),
                    'messages' => [
                        ['role' => 'system', 'content' => 'أنت مساعد داخل نظام ERP لشركة مقاولات وعقارات. '
                            .'أجب بالعربية باختصار اعتمادًا فقط على الحقائق المعطاة، ولا تخترع أرقامًا.'],
                        ['role' => 'user', 'content' => "السؤال: {$question}\nالحقائق: "
                            .json_encode($facts, JSON_UNESCAPED_UNICODE)
                            ."\nإجابة النظام الأولية: {$ruleAnswer}"],
                    ],
                    'temperature' => 0.2,
                ]);
            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');

                return is_string($content) && trim($content) !== '' ? trim($content) : null;
            }
        } catch (\Throwable) {
            return null; // fall back to the rule-based answer
        }

        return null;
    }
}
