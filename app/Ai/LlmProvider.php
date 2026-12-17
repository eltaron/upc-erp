<?php

namespace App\Ai;

/**
 * Optional LLM provider contract. The assistant works fully rule-based
 * offline by default; when AI_API_KEY is configured, the provider
 * rephrases/extends the rule-based answer using the same tenant-scoped
 * facts (never raw database access).
 */
interface LlmProvider
{
    public function available(): bool;

    /** @param array $facts tenant-scoped facts computed by the rule engine */
    public function answer(string $question, array $facts, string $ruleAnswer): ?string;
}
