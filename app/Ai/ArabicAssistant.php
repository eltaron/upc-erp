<?php

namespace App\Ai;

use App\Accounting\AccountingService;
use App\Models\AiQuery;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\MaintenanceRequest;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;

/**
 * Sprint 17 — Arabic AI assistant inside the ERP.
 * Intent-based query engine over the current tenant's data (all queries go
 * through tenant-scoped models). Works fully offline/rule-based; an
 * optional LLM provider may rephrase using the same computed facts.
 * Every question is audit-logged.
 */
class ArabicAssistant
{
    public function __construct(private ?LlmProvider $llm = null)
    {
        $this->llm ??= new OpenAiCompatibleProvider;
    }

    /** @return array{answer:string, intent:string, facts:array, provider:string, suggestions:array} */
    public function ask(string $question, ?User $user = null): array
    {
        [$intent, $answer, $facts] = $this->resolve($question);
        $provider = 'rule-based';
        if ($intent !== 'help' && $this->llm->available()) {
            $llmAnswer = $this->llm->answer($question, $facts, $answer);
            if ($llmAnswer !== null) {
                $answer = $llmAnswer;
                $provider = 'llm';
            }
        }
        AiQuery::create([
            'user_id' => $user?->id, 'question' => $question, 'intent' => $intent,
            'answer' => $answer, 'provider' => $provider,
        ]);

        return ['answer' => $answer, 'intent' => $intent, 'facts' => $facts,
            'provider' => $provider, 'suggestions' => self::suggestions()];
    }

    public static function suggestions(): array
    {
        return [
            'مين المتأخر في الأقساط؟',
            'تكلفة المشاريع وصلت لكام؟',
            'حضور العمال النهاردة عامل إزاي؟',
            'مبيعات الوحدات أخبارها إيه؟',
            'طلبات الصيانة المفتوحة كام؟',
            'الفواتير غير المحصلة كام؟',
            'رصيد البنك والنقدية كام؟',
        ];
    }

    /** Normalise Arabic for matching: diacritics, ة/ه, ى/ي, إ/ا, tatweel. */
    public static function normalize(string $text): string
    {
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);

        return mb_strtolower(strtr($text, [
            'ة' => 'ه', 'ى' => 'ي', 'إ' => 'ا', 'أ' => 'ا', 'آ' => 'ا', 'ؤ' => 'و', 'ئ' => 'ي',
        ]));
    }

    private function has(string $q, array $words): bool
    {
        foreach ($words as $word) {
            if (str_contains($q, self::normalize($word))) {
                return true;
            }
        }

        return false;
    }

    private function resolve(string $question): array
    {
        $q = self::normalize($question);

        return match (true) {
            $this->has($q, ['قسط', 'اقساط', 'متأخر', 'تحصيل']) => $this->overdueInstallments(),
            $this->has($q, ['صيانه', 'صيانة']) => $this->maintenance(),
            $this->has($q, ['حضور', 'غياب', 'عمال', 'موظفين', 'مهندسين']) => $this->attendance(),
            $this->has($q, ['وحدات', 'مبيعات', 'بيع', 'حجز']) => $this->sales(),
            $this->has($q, ['فواتير', 'فاتوره', 'محصله', 'مديونيه', 'ذمم']) => $this->invoices(),
            $this->has($q, ['بنك', 'نقديه', 'كاش', 'رصيد']) => $this->cash(),
            $this->has($q, ['مشروع', 'مشاريع', 'تكلفه', 'تكاليف']) => $this->projects(),
            default => $this->help(),
        };
    }

    private function overdueInstallments(): array
    {
        $rows = InstallmentSchedule::query()
            ->where('due_date', '<', now()->toDateString())
            ->whereColumn('paid_amount', '<', 'amount')
            ->with('saleContract.client:id,name', 'saleContract.unit:id,code')
            ->orderBy('due_date')->limit(20)->get();
        $total = round($rows->sum(fn ($s) => (float) $s->amount - (float) $s->paid_amount), 2);
        $facts = ['overdueCount' => $rows->count(), 'overdueTotal' => $total,
            'items' => $rows->map(fn ($s) => [
                'client' => $s->saleContract?->client?->name, 'unit' => $s->saleContract?->unit?->code,
                'dueDate' => $s->due_date?->toDateString(),
                'remaining' => round((float) $s->amount - (float) $s->paid_amount, 2),
            ])->all()];
        $answer = $rows->isEmpty()
            ? 'لا توجد أقساط متأخرة حاليًا. 👏'
            : "يوجد {$rows->count()} قسط متأخر بإجمالي ".number_format($total)." — أقدمها: "
                .collect($facts['items'])->take(5)->map(fn ($i) => "{$i['client']} (وحدة {$i['unit']}, استحق {$i['dueDate']}, المتبقي ".number_format($i['remaining']).')')->implode('؛ ');

        return ['overdue_installments', $answer, $facts];
    }

    private function projects(): array
    {
        $rows = Project::query()->orderByDesc('contract_value')->limit(10)->get();
        $facts = ['projects' => $rows->map(fn ($p) => [
            'code' => $p->code, 'status' => $p->status,
            'contractValue' => (float) $p->contract_value, 'cost' => (float) $p->cost,
            'margin' => round((float) $p->contract_value - (float) $p->cost, 2),
        ])->all(),
            'totalContractValue' => round((float) $rows->sum('contract_value'), 2),
            'totalCost' => round((float) $rows->sum('cost'), 2)];
        $answer = $rows->isEmpty() ? 'لا توجد مشاريع مسجلة بعد.'
            : 'إجمالي قيمة عقود المشاريع المعروضة '.number_format($facts['totalContractValue'])
                .' والتكلفة المسجلة '.number_format($facts['totalCost']).'. أبرزها: '
                .collect($facts['projects'])->take(3)->map(fn ($p) => "{$p['code']} (عقد ".number_format($p['contractValue']).'، تكلفة '.number_format($p['cost']).')')->implode('؛ ');

        return ['project_costs', $answer, $facts];
    }

    private function attendance(): array
    {
        $today = now()->toDateString();
        $rows = Attendance::query()->whereDate('date', $today)->get();
        $facts = [
            'date' => $today, 'recorded' => $rows->count(),
            'present' => $rows->whereIn('status', ['present', 'late'])->count(),
            'late' => $rows->where('status', 'late')->count(),
            'absent' => $rows->where('status', 'absent')->count(),
            'activeEmployees' => Employee::where('status', 'active')->count(),
            'byType' => Employee::where('status', 'active')
                ->selectRaw('workforce_type, count(*) as c')->groupBy('workforce_type')
                ->pluck('c', 'workforce_type')->all(),
        ];
        $answer = "حضور اليوم ({$today}): مسجل {$facts['recorded']}، حاضر {$facts['present']} (منهم {$facts['late']} متأخر)، "
            ."غائب {$facts['absent']}، من إجمالي {$facts['activeEmployees']} موظف نشط.";

        return ['attendance_today', $answer, $facts];
    }

    private function sales(): array
    {
        $byStatus = Unit::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $facts = ['unitsByStatus' => $byStatus, 'totalUnits' => array_sum($byStatus),
            'soldValue' => round((float) Unit::where('status', 'sold')->sum('price'), 2),
            'availableValue' => round((float) Unit::where('status', 'available')->sum('price'), 2)];
        $answer = 'الوحدات: '.collect($byStatus)->map(fn ($c, $s) => "$s: $c")->implode('، ')
            .'. قيمة المباع '.number_format($facts['soldValue']).' وقيمة المتاح '.number_format($facts['availableValue']).'.';

        return ['unit_sales', $answer, $facts];
    }

    private function maintenance(): array
    {
        $open = MaintenanceRequest::whereIn('status', ['open', 'assigned', 'in_progress', 'on_hold']);
        $facts = ['open' => (clone $open)->count(),
            'urgent' => (clone $open)->where('priority', 'urgent')->count(),
            'slaBreached' => (clone $open)->where('sla_due_at', '<', now())->count(),
            'avgRating' => round((float) MaintenanceRequest::whereNotNull('satisfaction_rating')->avg('satisfaction_rating'), 2)];
        $answer = "طلبات الصيانة المفتوحة: {$facts['open']} (عاجل: {$facts['urgent']}، متجاوزة SLA: {$facts['slaBreached']}). "
            ."متوسط رضا العملاء: {$facts['avgRating']}/5.";

        return ['maintenance_open', $answer, $facts];
    }

    private function invoices(): array
    {
        $unpaid = Invoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft']);
        $facts = ['unpaidCount' => (clone $unpaid)->count(),
            'unpaidTotal' => round((float) (clone $unpaid)->sum('total') - (float) (clone $unpaid)->sum('paid'), 2),
            'overdueCount' => (clone $unpaid)->whereDate('due_date', '<', now())->count()];
        $answer = "الفواتير غير المحصلة: {$facts['unpaidCount']} فاتورة بإجمالي متبقٍ "
            .number_format($facts['unpaidTotal'])." (منها {$facts['overdueCount']} متأخرة عن الاستحقاق).";

        return ['unpaid_invoices', $answer, $facts];
    }

    private function cash(): array
    {
        $service = app(AccountingService::class);
        $cash = $service->account('1000')->balance();
        $bank = $service->account('1100')->balance();
        $facts = ['cash' => $cash, 'bank' => $bank, 'total' => round($cash + $bank, 2)];
        $answer = 'رصيد النقدية '.number_format($cash).' والبنك '.number_format($bank)
            .' (الإجمالي '.number_format($facts['total']).') حسب دفتر الأستاذ.';

        return ['cash_balance', $answer, $facts];
    }

    private function help(): array
    {
        return ['help',
            'أقدر أساعدك في أسئلة عن: الأقساط المتأخرة، تكاليف المشاريع، حضور العمال والمهندسين، '
            .'مبيعات الوحدات، طلبات الصيانة، الفواتير غير المحصلة، وأرصدة البنك والنقدية. جرّب أحد الاقتراحات.',
            []];
    }
}
