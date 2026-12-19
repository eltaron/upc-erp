<?php

namespace Tests\Feature;

use App\Ai\ArabicAssistant;
use App\Models\AiQuery;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Sprint 17: Arabic AI assistant. */
class AiAssistantTest extends TestCase
{
    public function test_arabic_normalization_and_intents(): void
    {
        $this->assertSame('الصيانه', ArabicAssistant::normalize('الصيانة'));
        $this->actingAs($this->staff('admin'));

        $cases = [
            'مين المتأخر في الأقساط؟' => 'overdue_installments',
            'تكلفة المشاريع وصلت لكام؟' => 'project_costs',
            'حضور العمال النهاردة عامل إزاي؟' => 'attendance_today',
            'مبيعات الوحدات أخبارها إيه؟' => 'unit_sales',
            'طلبات الصيانة المفتوحة كام؟' => 'maintenance_open',
            'الفواتير غير المحصلة كام؟' => 'unpaid_invoices',
            'رصيد البنك كام؟' => 'cash_balance',
            'إيه الأخبار؟' => 'help',
        ];
        foreach ($cases as $question => $intent) {
            $this->api('POST', '/erp/api/ai/ask', ['question' => $question])
                ->assertOk()->assertJsonPath('intent', $intent)
                ->assertJsonPath('provider', 'rule-based');
        }
        $this->assertSame(count($cases), AiQuery::count()); // audit log
    }

    public function test_answers_use_real_tenant_data(): void
    {
        $this->actingAs($this->staff('admin'));
        $res = $this->api('POST', '/erp/api/ai/ask', ['question' => 'مبيعات الوحدات؟'])->assertOk();
        $this->assertGreaterThan(0, $res->json('facts.totalUnits'));
        $this->assertNotSame('', $res->json('answer'));

        $history = $this->api('GET', '/erp/api/ai/history')->assertOk()->json('data');
        $this->assertCount(1, $history);
        $this->assertSame('unit_sales', $history[0]['intent']);
    }

    public function test_llm_provider_rephrases_when_configured_and_falls_back(): void
    {
        config(['saas.ai.api_key' => 'test-key']);
        Http::fakeSequence('*/chat/completions')
            ->push(['choices' => [['message' => ['content' => 'إجابة مصاغة بالذكاء الاصطناعي']]]], 200)
            ->push([], 500);
        $this->actingAs($this->staff('admin'));
        $this->api('POST', '/erp/api/ai/ask', ['question' => 'رصيد البنك كام؟'])
            ->assertOk()->assertJsonPath('provider', 'llm')
            ->assertJsonPath('answer', 'إجابة مصاغة بالذكاء الاصطناعي');

        $this->api('POST', '/erp/api/ai/ask', ['question' => 'رصيد البنك كام؟'])
            ->assertOk()->assertJsonPath('provider', 'rule-based');
    }

    public function test_assistant_page_renders(): void
    {
        $this->actingAs($this->staff('admin'));
        $this->get('/erp/ai-assistant')->assertOk()->assertSee('المساعد الذكي', false);
    }
}
