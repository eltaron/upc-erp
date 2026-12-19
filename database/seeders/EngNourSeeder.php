<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PortfolioProject;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sprint 25 — Eng. Nour El-Den Ghanem Yousef as a complete engineer
 * account of UPC-SaaS (tenant `eng-nour`, engineer package, eng-nour
 * theme, public /site/eng-nour + /profile/eng-nour + CV).
 *
 * Every personal detail below is extracted faithfully from the existing
 * legacy profile page (resources/views/profiles/nour.blade.php, which
 * stays live at /eng-nour) — nothing invented. Social accounts
 * (LinkedIn/X/Instagram) do not exist in the source data, so none are
 * seeded; only WhatsApp (from his published number) is linked.
 *
 * Demo/local only, like the other demo accounts: DatabaseSeeder calls
 * this only for local/staging (or SEED_DEMO_DATA=true), and the guard
 * below refuses production. The demo password must be rotated before
 * any real use. Idempotent — safe to re-run (updates in place).
 */
class EngNourSeeder extends Seeder
{
    public const EMAIL = 'eng_nour2006@yahoo.com';

    /** Local/demo only — rotate before production use. */
    public const DEMO_PASSWORD = 'nour123';

    public function run(): void
    {
        if (app()->isProduction() && ! filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        $plan = Plan::where('slug', 'engineer')->first();
        if (! $plan) {
            return; // SaasSeeder must run first
        }

        $tenant = Tenant::updateOrCreate(
            ['slug' => 'eng-nour'],
            [
                'name' => 'م. نور الدين غانم يوسف',
                'display_name' => 'م. نور الدين غانم يوسف',
                'status' => 'active',
                'account_type' => 'engineer',
                'company_type' => null,
                'specializations' => null,
                'role_seats' => ['admin' => 1],
                'theme' => 'eng-nour',
                'site_published' => true,
                'market' => 'SA',
                'currency' => 'SAR',
                'vat_rate' => 15,
                'timezone' => 'Asia/Riyadh',
                'locale' => 'ar',
            ]
        );

        // Role templates copied from tenant #1 (same as provisioning).
        $upcId = Tenant::where('slug', config('saas.default_tenant', 'upc'))->value('id');
        $templates = Role::withoutTenantScope()
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $upcId))
            ->get();
        $adminRole = null;
        foreach ($templates as $template) {
            $role = Role::withoutTenantScope()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $template->slug],
                ['name' => $template->getTranslations('name'), 'modules' => $template->modules]
            );
            if ($template->slug === 'admin') {
                $adminRole = $role;
            }
        }
        $adminRole ??= Role::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'admin'],
            ['name' => ['ar' => 'مدير النظام', 'en' => 'Administrator'], 'modules' => ['*']]
        );

        $user = User::withoutTenantScope()->updateOrCreate(
            ['email' => self::EMAIL],
            [
                'tenant_id' => $tenant->id,
                'name' => 'م. نور الدين غانم يوسف',
                'password' => self::DEMO_PASSWORD, // hashed by cast — demo only
                'phone' => '+966 55 126 1510',
                'status' => 'active',
                'role_id' => $adminRole->id,
                'is_platform_admin' => false,
            ]
        );

        Subscription::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'plan_id' => $plan->id,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => now()->addYear(),
            ]
        );

        Profile::withoutTenantScope()->updateOrCreate(
            ['slug' => 'eng-nour'],
            [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'type' => 'engineer',
                'name' => 'م. نور الدين غانم يوسف',
                'headline' => 'مدير مشاريع · محكّم وخبير هندسي',
                'bio' => '20 عاماً في إدارة وتنفيذ مشاريع البناء الكبرى بالمملكة، منها 6 سنوات مدير مشاريع في مكتب إدارة المشاريع PMO بشركة نسيج - ريتال. محكّم وخبير هندسي في القضايا والنزاعات الهندسية، والمدير العام لشركة الترا بروجرس للمقاولات العامة. مهندس ومدير مشاريع معتمد PMP و RMP، واستشاري بالهيئة السعودية للمهندسين، وعضو اتحاد المهندسين العرب.',
                'photo' => '/assets/img/nour/portrait.jpg',
                'location' => 'الخبر، المملكة العربية السعودية',
                'email' => self::EMAIL,
                'phone' => '+966 55 126 1510',
                'skills' => [
                    'التحكيم في النزاعات الهندسية', 'تقارير الخبرة الفنية',
                    'تحليل التأخير والمطالبات', 'حصر الأعمال والمستخلصات',
                    'فحص عيوب التنفيذ', 'مراجعة العقود (FIDIC)',
                    'إدارة المشاريع (PMO)', 'إدارة المخاطر',
                    'الهندسة الكهربائية', 'أعمال MEP',
                ],
                'experience' => $this->experience(),
                'projects' => $this->projects($upcId),
                'education' => [
                    ['degree' => 'ماجستير العلوم في الهندسة الكهربائية', 'school' => 'جامعة الأزهر — مصر', 'year' => '2017'],
                    ['degree' => 'دبلوم هندسة القوى الكهربائية', 'school' => 'جامعة الأزهر', 'year' => '2010'],
                    ['degree' => 'بكالوريوس الهندسة الكهربائية', 'school' => 'جامعة القاهرة', 'year' => '2006'],
                ],
                'certifications' => $this->certifications(),
                'socials' => ['whatsapp' => 'https://wa.me/966551261510'],
                'meta' => [
                    'name_en' => 'Eng. Nour El-Den Ghanem Yousef',
                    'headline_en' => 'General Manager · Project Manager · Engineering Arbitrator & Expert',
                    'nationality' => 'Egypt',
                    'languages' => ['العربية', 'الإنجليزية'],
                    'years_experience' => '20+',
                    'legacy_profile' => '/eng-nour',
                    'portfolio_deck' => '/assets/files/eng-nour-portfolio-2026.pptx',
                    'portfolio_pdf' => '/assets/files/eng-nour-portfolio-2026.pdf',
                    'memberships' => [
                        ['name' => 'الهيئة السعودية للمهندسين — مستشار', 'number' => '157117'],
                        ['name' => 'اتحاد المهندسين العرب', 'number' => '16/16407'],
                        ['name' => 'نقابة المهندسين المصرية', 'number' => '62/07346'],
                        ['name' => 'معهد إدارة المشاريع PMI', 'number' => '6764251'],
                    ],
                    'sectors' => ['البنية التحتية', 'المنشآت الصناعية', 'الأبراج السكنية متعددة الطوابق', 'منشآت الرعاية الصحية', 'المباني التجارية'],
                ],
                'published' => true,
                'theme' => 'eng-nour',
            ]
        );
    }

    /** Career history exactly as on the legacy /eng-nour page. */
    private function experience(): array
    {
        return [
            ['title' => 'المدير العام', 'company' => 'شركة الترا بروجرس للمقاولات العامة (UPC) — الخبر',
                'from' => '2026', 'to' => 'حتى الآن',
                'summary' => 'قيادة الشركة استراتيجياً وتشغيلياً عبر أعمال المقاولات العامة والأعمال الكهروميكانيكية MEP والطاقة الشمسية. الإشراف على محفظة مشاريع الشركة التجارية والفندقية والسكنية والصناعية والحكومية في المنطقة الشرقية. تطبيق منهجيات PMO في التخطيط والتكلفة والجودة والمخاطر على جميع مشاريع الشركة. بناء الشراكات مع الملاك والمطورين والاستشاريين وتمثيل الشركة أمام الجهات الرسمية.'],
            ['title' => 'مدير مشاريع — مكتب إدارة المشاريع (PMO)', 'company' => 'شركة نسيج للإدارة / ريتال للتطوير العمراني · 6 سنوات',
                'from' => '2020', 'to' => '09/2026',
                'summary' => 'إدارة ومتابعة محفظة إنشاءات عقارية كبرى ضمن مكتب إدارة المشاريع، ورفع جودة أكثر من 10 مشاريع عملاقة. وضع معايير الحوكمة والتقارير الموحدة للمشاريع ومتابعة مؤشرات الأداء (الزمن، التكلفة، الجودة). إدارة الجداول الزمنية والميزانيات والموارد لتحقيق مراحل المشاريع وتسليماتها. إعداد دراسات الجدوى وتقييم المخاطر وتحليل التكلفة والعائد لدعم قرارات الإدارة العليا. التنسيق بين الاستشاريين والمقاولين والفرق الفنية، ومعالجة المطالبات والأوامر التغييرية. قيادة الفرق الهندسية وتوجيهها ودعمها فنياً — بما فيها الأنظمة الكهربائية — في جميع مراحل المشروع.'],
            ['title' => 'مهندس كهربائي أول — استشاري ومهندس إشراف', 'company' => 'شركة تعزيز للتطوير العقاري / مجموعة الزهراني القابضة',
                'from' => '2017', 'to' => '2020',
                'summary' => 'برج تعزيز — المالك: شركة تعزيز للتطوير العقاري، الاستشاري: سمير خيرالله وشركاه، المقاول: شركة بروجكت بيلد.'],
            ['title' => 'مدير مشاريع', 'company' => 'شركة الزهراني للتجارة والمقاولات',
                'from' => '2014', 'to' => '2017',
                'summary' => 'إدارة مشاريع سكنية وتعليمية حكومية من التخطيط حتى التسليم.'],
            ['title' => 'مهندس إشراف', 'company' => 'مجموعة المهنيين الاستشارية — السعودية',
                'from' => '2012', 'to' => '2014',
                'summary' => 'الإشراف على مشاريع وزارة التعليم.'],
            ['title' => 'مهندس كهرباء', 'company' => 'شركة شمال الدلتا لتوزيع الكهرباء — مصر',
                'from' => '2007', 'to' => '2012',
                'summary' => 'مراجع داخلي لنظام الجودة ISO 9001:2008 ومسؤول المكتب الفني. مهندس تصميم ومنسق لأعمال الجهد المتوسط والمنخفض. توصيل التيار لجميع محطات المياه بمدينة الحامول ورفع قدرات المحولات. تحويل الخطوط الهوائية إلى كابلات أرضية وتحسين قدرة الشبكات وموازنة الأحمال. صيانة شبكات الجهد المتوسط والمنخفض.'],
        ];
    }

    /**
     * Earlier projects he managed (legacy page) + every UPC portfolio
     * project delivered under his management as GM (same source the
     * legacy page lists live).
     */
    private function projects(?int $upcId): array
    {
        $earlier = [
            // Nesaj / Retal PMO 2020–2026
            ['مشروع جبين — الهيئة الملكية للجبيل وينبع', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['فندق نوبو', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['ريتال رايز', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['مشروع إيوان ثروة — 386 فيلا', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['مشروع الرمال — ترميم 52 فيلا بالخبر', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['نسيج تاون الخبر — 118 فيلا', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['نسيج تاون 2 — 1,653 فيلا', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['مسجد نسيج', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['مسجد الفوزان', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['نادي أرسان الشاطئي', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['فيلا عبدالله الفوزان', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['فيلا خالد الفوزان', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['مزرعة سلاسل (الموقع العام، السكن، فيلا، مسبح، محطة R.O)', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            ['نايس جدة', 'مدير مشاريع PMO — نسيج / ريتال', '2020 — 09/2026'],
            // Ta'aziz 2017–2020
            ['برج تعزيز', 'مهندس كهربائي أول — استشاري وإشراف', '2017 — 2020'],
            // Al Zahrani 2014–2017
            ['سكن ضباط حرس الحدود بالعزيزية: 20 فيلا، مسجد، مبنى إداري', 'مدير مشاريع — الزهراني', '2014 — 2017'],
            ['المستودعات وورش الصيانة — جامعة الدمام', 'مدير مشاريع — الزهراني', '2014 — 2017'],
            ['خدمات الإعاشة (رجال 18) — جامعة الدمام', 'مدير مشاريع — الزهراني', '2014 — 2017'],
            ['المكتبة المركزية — جامعة الدمام', 'مدير مشاريع — الزهراني', '2014 — 2017'],
        ];
        $projects = collect($earlier)->map(fn ($p) => [
            'title' => $p[0], 'role' => $p[1], 'year' => $p[2], 'summary' => '',
        ])->all();

        if ($upcId) {
            foreach (PortfolioProject::withoutTenantScope()->where('tenant_id', $upcId)->orderBy('sort')->get() as $p) {
                $projects[] = [
                    'title' => $p->getTranslation('title', 'ar', false) ?: $p->getTranslation('title', 'en', false),
                    'role' => 'المدير العام — الترا بروجرس للمقاولات (UPC)',
                    'year' => $p->year,
                    'summary' => mb_substr(strip_tags((string) ($p->getTranslation('description', 'ar', false) ?? '')), 0, 200),
                ];
            }
        }

        return $projects;
    }

    /** PMP/RMP + memberships + training courses + certificate documents. */
    private function certifications(): array
    {
        $certs = [
            ['name' => 'محترف إدارة المشاريع PMP — معهد إدارة المشاريع PMI (2021)'],
            ['name' => 'محترف إدارة المخاطر RMP — معهد إدارة المشاريع PMI (2021)'],
            ['name' => 'شهادة تصنيف مستشار — الهيئة السعودية للمهندسين (157117)'],
            ['name' => 'بطاقة الاعتماد المهني — SCE · Tawakkalna'],
            ['name' => 'شهادة تقدير — وزارة التعليم السعودية'],
            ['name' => 'شهادة اتحاد المهندسين العرب (16/16407)'],
            ['name' => 'قيد نقابة المهندسين المصرية (62/07346)'],
            ['name' => 'بطاقات العضوية المهنية'],
            ['name' => 'مراجع داخلي لنظام الجودة ISO 9001'],
            ['name' => 'ورشة هندسة المخاطر الصناعية — جامعة القاهرة (2005)'],
            ['name' => 'جمعية مهندسي البترول SPE — التطوير الشخصي (2006)'],
            ['name' => 'الرخصة الدولية لقيادة الحاسب ICDL (2007)'],
            ['name' => 'صيانة الحاسب Hardware & Software'],
            ['name' => 'مركز البحوث والدراسات التجارية'],
        ];
        foreach (range(1, 9) as $i) {
            $certs[] = ['name' => "دورة تدريبية — مركز تدريب شمال الدلتا (N.D.E.C #{$i})"];
        }
        foreach ([
            'مهندس حماية وقياسات', 'مهندس اختبارات', 'مهندس الفصل والتوصيل الآلي',
            'مهندس صيانة وتشغيل', 'مهندس دعم فني', 'مهندس مشروعات',
            'مهندس تحكم وتشغيل', 'مراجع داخلي ISO 9001:2008',
            'مهندس جودة القدرة الكهربائية', 'مهندس صيانة الحاسب (Hardware & Software)',
        ] as $course) {
            $certs[] = ['name' => 'دورة: '.$course];
        }

        return $certs;
    }
}
