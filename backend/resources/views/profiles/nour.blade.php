@extends('layouts.site')

@section('title', tr('م. نور الدين غانم يوسف | مدير مشاريع · محكّم وخبير هندسي', 'Eng. Nour El-Den Ghanem Yousef | Project Manager · Engineering Arbitrator & Expert'))
@section('description', tr('مدير مشاريع ومحكّم وخبير هندسي في القضايا والنزاعات الهندسية بخبرة 20 عاماً في مشاريع البناء الكبرى بالمملكة — المدير العام لشركة الترا بروجرس للمقاولات العامة، استشاري الهيئة السعودية للمهندسين، PMP و RMP.', 'Project Manager and engineering arbitrator & expert for construction disputes with 20 years in major KSA projects — General Manager of Ultra Progress General Contracting, SCE Consultant, PMP & RMP.'))
@section('body')data-page="profile" data-layout="standalone" data-curtain="N.G" data-title-en="Eng. Nour El-Den Ghanem Yousef | Project Manager · Engineering Arbitrator & Expert"@endsection

@section('og_image', asset('assets/img/og/eng-nour.jpg'))
@section('og_type', 'profile')
@push('jsonld')
<script type="application/ld+json">{!! json_encode([
  '@context' => 'https://schema.org',
  '@type' => 'ProfilePage',
  'url' => route('profiles.nour'),
  'mainEntity' => [
    '@type' => 'Person',
    '@id' => route('profiles.nour').'#person',
    'name' => tr('م. نور الدين غانم يوسف', 'Eng. Nour El-Den Ghanem Yousef'),
    'alternateName' => ['Nour El-Den Ghanem Yousef', 'نور الدين غانم يوسف', 'Eng. Nour Ghanem'],
    'image' => asset('assets/img/nour/portrait.jpg'),
    'jobTitle' => tr('المدير العام · مدير مشاريع · محكّم وخبير هندسي', 'General Manager · Project Manager · Engineering Arbitrator & Expert'),
    'description' => tr('مدير مشاريع ومحكّم وخبير هندسي في القضايا والنزاعات الهندسية بخبرة 20 عاماً في مشاريع البناء الكبرى بالمملكة، والمدير العام لشركة الترا بروجرس للمقاولات العامة.', 'Project manager and engineering arbitrator & expert in construction disputes with 20 years in major Saudi construction projects; General Manager of Ultra Progress General Contracting.'),
    'worksFor' => ['@id' => url('/').'#organization'],
    'nationality' => ['@type' => 'Country', 'name' => 'Egypt'],
    'workLocation' => ['@type' => 'Place', 'name' => tr('الخبر، المملكة العربية السعودية', 'Al Khobar, Saudi Arabia')],
    'knowsLanguage' => ['ar', 'en'],
    'knowsAbout' => ['Construction arbitration', 'Engineering expert witness', 'Delay & claims analysis', 'Project management (PMO)', 'Risk management', 'Electrical engineering', 'MEP', 'FIDIC contracts'],
    'alumniOf' => [['@type' => 'CollegeOrUniversity', 'name' => 'Cairo University'], ['@type' => 'CollegeOrUniversity', 'name' => 'Al-Azhar University']],
    'hasCredential' => [
      ['@type' => 'EducationalOccupationalCredential', 'name' => 'Project Management Professional (PMP)', 'credentialCategory' => 'certification', 'recognizedBy' => ['@type' => 'Organization', 'name' => 'Project Management Institute']],
      ['@type' => 'EducationalOccupationalCredential', 'name' => 'Risk Management Professional (RMP)', 'credentialCategory' => 'certification', 'recognizedBy' => ['@type' => 'Organization', 'name' => 'Project Management Institute']],
      ['@type' => 'EducationalOccupationalCredential', 'name' => 'Consultant — Saudi Council of Engineers (157117)', 'credentialCategory' => 'professional classification', 'recognizedBy' => ['@type' => 'Organization', 'name' => 'Saudi Council of Engineers']],
      ['@type' => 'EducationalOccupationalCredential', 'name' => 'MSc Electrical Engineering', 'credentialCategory' => 'degree', 'recognizedBy' => ['@type' => 'CollegeOrUniversity', 'name' => 'Al-Azhar University']],
    ],
    'telephone' => '+966551261510',
    'email' => 'eng_nour2006@yahoo.com',
  ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/profile.css') }}">
@endpush

@section('content')
  <div id="pfHeader"></div>
  <main id="main">
    <section class="hero pattern-bg" data-hero id="top"></section>
    <section class="section" id="about"></section>
    <section class="section section-navy pattern-bg" id="arbitration"></section>
    <section class="section section-sand pattern-bg" id="expertise"></section>
    <section class="section" id="experience"></section>
    <section class="section section-navy pattern-bg" id="upc"></section>
    <section class="section" id="projects"></section>
    <section class="section section-sand" id="education"></section>
    <section class="section" id="certificates"></section>
    <section class="section section-sand pf-dl-sec" id="portfolio"></section>
    <section class="cta-x" id="contact"></section>
  </main>
  <div id="pfFooter"></div>
@endsection

@push('scripts')
<script>
@verbatim
UPC.page(function () {
  const U = UPC, e = U.esc, L = o => (U.isAr() ? o[0] : o[1]), IMG = p => U.url('assets/img/' + p);
  const P = {
    phone: '+966 55 126 1510', tel: '+966551261510', wa: '966551261510', email: 'eng_nour2006@yahoo.com',
    stats: [[20, '+', ['سنة خبرة في قطاع البناء', 'Years in construction']], [0, '', ['مشروعاً لشركة الترا بروجرس', 'Ultra Progress projects']]],
    deck: 'assets/files/eng-nour-portfolio-2026.pptx', deckPdf: 'assets/files/eng-nour-portfolio-2026.pdf',
    arb: [
      ['fa-solid fa-scale-balanced', ['التحكيم في النزاعات الهندسية', 'Arbitration of engineering disputes'], ['الفصل في نزاعات عقود المقاولات والإنشاءات بين الملاك والمقاولين والاستشاريين بحياد واستقلالية.', 'Neutral, independent arbitration of construction-contract disputes between owners, contractors and consultants.']],
      ['fa-solid fa-file-signature', ['تقارير الخبرة الفنية', 'Expert-witness reports'], ['إعداد تقارير خبرة هندسية مسبّبة للمحاكم وهيئات التحكيم والجهات القضائية.', 'Reasoned engineering expert reports for courts, arbitral tribunals and judicial bodies.']],
      ['fa-solid fa-hourglass-half', ['تحليل التأخير والمطالبات', 'Delay & claims analysis'], ['تحليل الجداول الزمنية وأسباب التأخير وتقييم مطالبات التمديد والتعويض.', 'Schedule and delay analysis, assessing extension-of-time and compensation claims.']],
      ['fa-solid fa-calculator', ['حصر الأعمال والمستخلصات', 'Quantities & valuations'], ['حصر الأعمال المنفّذة وتقييم المستخلصات والأوامر التغييرية وفروقات الأسعار.', 'Measuring executed works and valuing payment certificates, variations and price differences.']],
      ['fa-solid fa-magnifying-glass', ['فحص عيوب التنفيذ', 'Defects investigation'], ['معاينة المواقع وفحص عيوب التنفيذ والأنظمة الكهربائية والميكانيكية وتحديد المسؤولية.', 'Site inspections and investigation of construction and MEP defects, establishing liability.']],
      ['fa-solid fa-file-contract', ['مراجعة العقود', 'Contract review'], ['مراجعة عقود المقاولات (بما فيها نماذج FIDIC) وتحليل الالتزامات والمخاطر التعاقدية.', 'Review of construction contracts (incl. FIDIC forms) and analysis of obligations and contractual risk.']]
    ],
    arbSteps: [[['دراسة الملف', 'Case review'], ['العقود والمراسلات والمستندات', 'Contracts, correspondence & records']], [['المعاينة الفنية', 'Site inspection'], ['الوقوف على الواقع وتوثيقه', 'Verify and document on site']], [['التحليل الهندسي', 'Engineering analysis'], ['الكميات والزمن والتكلفة والمسؤولية', 'Quantities, time, cost & liability']], [['التقرير المسبّب', 'Reasoned report'], ['رأي فني واضح قابل للاستناد', 'Clear, defensible technical opinion']]],
    sectors: [
      ['fa-solid fa-road-bridge', ['البنية التحتية', 'Infrastructure']], ['fa-solid fa-industry', ['المنشآت الصناعية', 'Industrial']],
      ['fa-solid fa-building', ['الأبراج السكنية متعددة الطوابق', 'Multistoried residential']], ['fa-solid fa-hospital', ['منشآت الرعاية الصحية', 'Healthcare']],
      ['fa-solid fa-city', ['المباني التجارية', 'Commercial buildings']]
    ],
    results: [['fa-solid fa-arrow-trend-up', ['زيادة الإنتاجية', 'Increased productivity']], ['fa-solid fa-coins', ['خفض تكاليف العمالة', 'Decreased labor costs']], ['fa-solid fa-medal', ['تحسين الجودة', 'Improved quality']]],
    recognized: [['الحياد والاستقلالية في الرأي الفني', 'Neutral, independent technical opinion'], ['الاهتمام بأدق التفاصيل', 'Attention to detail'], ['الالتزام بالمعايير والمواصفات', 'Adherence to standards'], ['خبرة فنية متقدمة', 'Highly developed technical expertise'], ['مهارات استثنائية في إدارة الفرق', 'Exceptional team-management skills'], ['إدارة كافة الجوانب الفنية للمشاريع المعقدة', 'Manages all technical aspects of complex projects'], ['قيادة فرق المهنيين لتحقيق أهداف المشروع', 'Directs professional teams to meet project goals']],
    xp: [
      { y: ['2026 — حتى الآن', '2026 — Present'], role: ['المدير العام', 'General Manager'], co: ['شركة الترا بروجرس للمقاولات العامة (UPC) — الخبر', 'Ultra Progress General Contracting (UPC) — Al Khobar'], current: true,
        pts: [
          ['قيادة الشركة استراتيجياً وتشغيلياً عبر أعمال المقاولات العامة والأعمال الكهروميكانيكية MEP والطاقة الشمسية.', 'Leading the company strategically and operationally across general contracting, MEP and solar works.'],
          ['الإشراف على محفظة مشاريع الشركة التجارية والفندقية والسكنية والصناعية والحكومية في المنطقة الشرقية.', "Overseeing the company's commercial, hospitality, residential, industrial and government portfolio in the Eastern Province."],
          ['تطبيق منهجيات PMO في التخطيط والتكلفة والجودة والمخاطر على جميع مشاريع الشركة.', 'Applying PMO methodology to planning, cost, quality and risk across every company project.'],
          ['بناء الشراكات مع الملاك والمطورين والاستشاريين وتمثيل الشركة أمام الجهات الرسمية.', 'Building partnerships with owners, developers and consultants and representing the company before authorities.']
        ],
        projects: [] },
      { y: ['2020 — 09/2026', '2020 — 09/2026'], role: ['مدير مشاريع — مكتب إدارة المشاريع (PMO)', 'Project Manager — Project Management Office (PMO)'], co: ['شركة نسيج للإدارة / ريتال للتطوير العمراني · 6 سنوات', 'Nesaj Management Company / Retal for Urban Development · 6 years'],
        pts: [
          ['إدارة ومتابعة محفظة إنشاءات عقارية كبرى ضمن مكتب إدارة المشاريع، ورفع جودة أكثر من 10 مشاريع عملاقة.', 'Managed a major real-estate construction portfolio within the PMO, enhancing the quality of 10+ high-value mega projects.'],
          ['وضع معايير الحوكمة والتقارير الموحدة للمشاريع ومتابعة مؤشرات الأداء (الزمن، التكلفة، الجودة).', 'Set project governance and unified reporting standards, tracking KPIs for time, cost and quality.'],
          ['إدارة الجداول الزمنية والميزانيات والموارد لتحقيق مراحل المشاريع وتسليماتها.', 'Managed schedules, budgets and resources to meet project milestones and deliverables.'],
          ['إعداد دراسات الجدوى وتقييم المخاطر وتحليل التكلفة والعائد لدعم قرارات الإدارة العليا.', 'Ran feasibility studies, risk assessments and cost-benefit analyses for executive decisions.'],
          ['التنسيق بين الاستشاريين والمقاولين والفرق الفنية، ومعالجة المطالبات والأوامر التغييرية.', 'Coordinated consultants, contractors and technical teams, handling claims and variation orders.'],
          ['قيادة الفرق الهندسية وتوجيهها ودعمها فنياً — بما فيها الأنظمة الكهربائية — في جميع مراحل المشروع.', 'Led and mentored engineering teams — including electrical systems — through all project phases.'],
          ['تطوير أنظمة التقارير وعمليات التشغيل وتحسين كفاءة جمع البيانات وتحليلها.', 'Drove continuous improvement of reporting and operational processes, streamlining data collection and analysis.'],
          ['بناء منظومة تواصل فعّالة ومستمرة مع العملاء وأصحاب المصلحة وفرق العمل.', 'Maintained a high-performance communication framework with clients, stakeholders and team members.']
        ],
        projects: [['مشروع جبين — الهيئة الملكية للجبيل وينبع', 'JABEEN Project — Royal Commission for Jubail & Yanbu'], ['فندق نوبو', 'Nobu Hotel'], ['ريتال رايز', 'Retal Rise'], ['مشروع إيوان ثروة — 386 فيلا', 'Ewan Tharwa — 386 villas'], ['مشروع الرمال — ترميم 52 فيلا بالخبر', 'Al Remal — renovation of 52 villas, Al-Khobar'], ['نسيج تاون الخبر — 118 فيلا', 'Nesaj Town Al-Khobar — 118 villas'], ['نسيج تاون 2 — 1,653 فيلا', 'Nesaj Town 2 — 1,653 villas'], ['مسجد نسيج', 'Nesaj Mosque'], ['مسجد الفوزان', 'Al Fozan Mosque'], ['نادي أرسان الشاطئي', 'Arsan Beach Club'], ['فيلا عبدالله الفوزان', 'Villa Abdalla Al-Fozan'], ['فيلا خالد الفوزان', 'Villa Khaled Al-Fozan'], ['مزرعة سلاسل (الموقع العام، السكن، فيلا، مسبح، محطة R.O)', 'Salasel Farm (site layout, housing, villa, pool building, R.O station)'], ['نايس جدة', 'Nice Jeddah']] },
      { y: ['2017 — 2020', '2017 — 2020'], role: ['مهندس كهربائي أول — استشاري ومهندس إشراف', 'Senior Electrical Engineer — Consultant & Supervision'], co: ['شركة تعزيز للتطوير العقاري / مجموعة الزهراني القابضة', "Ta'aziz Real Estate Development / Al-Zahrani Holding"],
        pts: [['برج تعزيز — المالك: شركة تعزيز للتطوير العقاري، الاستشاري: سمير خيرالله وشركاه، المقاول: شركة بروجكت بيلد.', "Ta'azeez Tower — Owner: Ta'aziz Real Estate; Consultant: Samir Khairallah & Partners; Contractor: Project Build Co."]],
        projects: [['برج تعزيز', "Ta'azeez Tower"]] },
      { y: ['2014 — 2017', '2014 — 2017'], role: ['مدير مشاريع', 'Project Manager'], co: ['شركة الزهراني للتجارة والمقاولات', 'Al Zahrani Trading & Contracting Co.'],
        pts: [['إدارة مشاريع سكنية وتعليمية حكومية من التخطيط حتى التسليم.', 'Managed government residential and education projects from planning to handover.']],
        projects: [['سكن ضباط حرس الحدود بالعزيزية: 20 فيلا، مسجد، مبنى إداري', 'Border Guard Officers Dormitories, Azizia: 20 villas, mosque, admin building'], ['المستودعات وورش الصيانة — جامعة الدمام', 'Warehouses & maintenance shops — Dammam University'], ['خدمات الإعاشة (رجال 18) — جامعة الدمام', 'Food services (Male 18) — Dammam University'], ['المكتبة المركزية — جامعة الدمام', 'Central Library — Dammam University']] },
      { y: ['2012 — 2014', '2012 — 2014'], role: ['مهندس إشراف', 'Supervision Engineer'], co: ['مجموعة المهنيين الاستشارية — السعودية', 'Consultancy Group Professionals — Saudi Arabia'],
        pts: [['الإشراف على مشاريع وزارة التعليم.', 'Supervising Ministry of Education projects.']], projects: [] },
      { y: ['2007 — 2012', '2007 — 2012'], role: ['مهندس كهرباء', 'Electrical Engineer'], co: ['شركة شمال الدلتا لتوزيع الكهرباء — مصر', 'North Delta Electricity Distribution Company — Egypt'],
        pts: [['مراجع داخلي لنظام الجودة ISO 9001:2008 ومسؤول المكتب الفني.', 'Internal auditor for ISO 9001:2008 and technical-office administrator.'], ['مهندس تصميم ومنسق لأعمال الجهد المتوسط والمنخفض.', 'Design engineer & coordinator for medium- and low-voltage works.'], ['توصيل التيار لجميع محطات المياه بمدينة الحامول ورفع قدرات المحولات.', 'Energised all water stations in Hamoul City and upgraded transformer capacities.'], ['تحويل الخطوط الهوائية إلى كابلات أرضية وتحسين قدرة الشبكات وموازنة الأحمال.', 'Converted overhead lines to underground cables, improved network capacity and balanced LV loads.'], ['صيانة شبكات الجهد المتوسط والمنخفض.', 'Maintenance of medium- and low-voltage networks.']], projects: [] }
    ],
    tiles: [['brochure/towers-b.jpg', ['فندق نوبو', 'Nobu Hotel'], ['الخبر', 'Al Khobar']], ['projects/taaziz-tower/01.jpg', ['برج تعزيز', "Ta'azeez Tower"], ['المنطقة الشرقية', 'Eastern Province']], ['projects/nesaj-tower/01.jpg', ['نسيج تاون', 'Nesaj Town'], ['الخبر', 'Al Khobar']], ['brochure/border-aerial.jpg', ['سكن حرس الحدود', 'Border Guard Housing'], ['العزيزية', 'Azizia']]],
    education: [
      ['2017', ['ماجستير العلوم في الهندسة الكهربائية', 'Master of Science, Electrical Engineering'], ['جامعة الأزهر — مصر', 'Al-Azhar University — Egypt'], 'fa-solid fa-graduation-cap'],
      ['2010', ['دبلوم هندسة القوى الكهربائية', 'Diploma in Electrical Power Engineering'], ['جامعة الأزهر', 'Al-Azhar University'], 'fa-solid fa-bolt'],
      ['2006', ['بكالوريوس الهندسة الكهربائية', 'Bachelor of Engineering (BSc), Electrical'], ['جامعة القاهرة', 'Cairo University'], 'fa-solid fa-building-columns'],
      ['2021', ['محترف إدارة المشاريع PMP', 'Project Management Professional (PMP)'], ['معهد إدارة المشاريع PMI — الولايات المتحدة', 'PMI — USA'], 'fa-solid fa-diagram-project'],
      ['2021', ['محترف إدارة المخاطر RMP', 'Risk Management Professional (RMP)'], ['معهد إدارة المشاريع PMI — الولايات المتحدة', 'PMI — USA'], 'fa-solid fa-shield-halved']
    ],
    memberships: [[['الهيئة السعودية للمهندسين — مستشار', 'Saudi Council of Engineers — Consultant'], '157117', 'fa-solid fa-id-card'], [['اتحاد المهندسين العرب', 'Federation of Arab Engineers'], '16/16407', 'fa-solid fa-people-group'], [['نقابة المهندسين المصرية', 'Egyptian Syndicate of Engineers'], '62/07346', 'fa-solid fa-landmark'], [['معهد إدارة المشاريع PMI', 'Project Management Institute (PMI)'], '6764251', 'fa-solid fa-globe']],
    courses: [['مهندس حماية وقياسات', 'Protection & Measurements Engineer'], ['مهندس اختبارات', 'Testing Engineer'], ['مهندس الفصل والتوصيل الآلي', 'Automatic Connection & Disconnection Engineer'], ['مهندس صيانة وتشغيل', 'Maintenance & Operation Engineer'], ['مهندس دعم فني', 'Technical Support Engineer'], ['مهندس مشروعات', 'Project Engineer'], ['مهندس تحكم وتشغيل', 'Control & Operation Engineer'], ['مراجع داخلي ISO 9001:2008', 'Internal Auditor — ISO 9001:2008'], ['مهندس جودة القدرة الكهربائية', 'Electrical Power Quality Engineer'], ['الرخصة الدولية لقيادة الحاسب ICDL', 'ICDL — International Computer Driving License'], ['صيانة الحاسب (Hardware & Software)', 'PC Maintenance (Hardware & Software)']],
    certs: [
      ['sce-consultant', 'pro', ['شهادة تصنيف مستشار — الهيئة السعودية للمهندسين', 'SCE Consultant Classification'], '157117'],
      ['sce-card', 'pro', ['بطاقة الاعتماد المهني', 'Professional Accreditation Card'], 'SCE · Tawakkalna'],
      ['moe-appreciation', 'pro', ['شهادة تقدير — وزارة التعليم السعودية', 'Appreciation — Saudi Ministry of Education'], 'MOE'],
      ['arab-engineers', 'pro', ['شهادة اتحاد المهندسين العرب', 'Federation of Arab Engineers'], '16/16407'],
      ['syndicate', 'pro', ['قيد نقابة المهندسين المصرية', 'Egyptian Syndicate of Engineers'], '62/07346'],
      ['membership-cards', 'pro', ['بطاقات العضوية المهنية', 'Professional membership cards'], ''],
      ['masters', 'edu', ['شهادة الماجستير — جامعة الأزهر', "Master's degree — Al-Azhar University"], '2017'],
      ['diploma', 'edu', ['دبلوم هندسة القوى الكهربائية', 'Diploma — Electrical Power'], '2010'],
      ['bsc-cairo', 'edu', ['بكالوريوس الهندسة — جامعة القاهرة', 'BSc Engineering — Cairo University'], '2006'],
      ['quality-internal-audit', 'train', ['مراجع داخلي لنظام الجودة', 'Quality internal auditing'], 'ISO 9001'],
      ['industrial-risk', 'train', ['ورشة هندسة المخاطر الصناعية — جامعة القاهرة', 'Industrial Risk Engineering workshop — Cairo Univ.'], '2005'],
      ['spe-cairo', 'train', ['جمعية مهندسي البترول SPE — التطوير الشخصي', 'SPE — Personal development program'], '2006'],
      ['icdl', 'train', ['الرخصة الدولية لقيادة الحاسب ICDL', 'ICDL — Certificate of Achievement'], '2007'],
      ['pc-maintenance', 'train', ['صيانة الحاسب Hardware & Software', 'PC Maintenance (HW & SW)'], ''],
      ['commercial-studies', 'train', ['مركز البحوث والدراسات التجارية', 'Commercial Research & Studies Center'], ''],
      ...[1, 2, 3, 4, 5, 6, 7, 8, 9].map(i => ['ndec-' + i, 'train', ['دورة تدريبية — مركز تدريب شمال الدلتا', 'Training course — North Delta Training Center'], 'N.D.E.C #' + i])
    ]
  };
  P.recognized.push(['فهم عميق للعقود والمطالبات', 'Deep command of contracts & claims']);
  const projects = U.store.all('projects').slice().sort((a, b) => (a.status === 'ongoing' ? 0 : 1) - (b.status === 'ongoing' ? 0 : 1)), cats = U.store.all('categories');   // ongoing first
  P.stats[1][0] = projects.length;
  const sup = (v, s) => `<span data-count="${v}">${U.fmt.num(v, String(v).includes('.') ? 1 : 0)}</span>${s ? `<sup>${e(s)}</sup>` : ''}`;
  const kick = (n, t) => `<div class="kicker"><span class="k-num">${n}</span><span>${t}</span></div>`;
  const nav = [['#about', ['نبذة', 'About']], ['#arbitration', ['التحكيم والخبرة', 'Arbitration']], ['#experience', ['المسيرة', 'Career']], ['#upc', ['الترا بروجرس', 'Ultra Progress']], ['#projects', ['المشاريع', 'Projects']], ['#education', ['المؤهلات', 'Qualifications']], ['#certificates', ['الشهادات', 'Certificates']]];
  const name = L(['م. نور الدين غانم يوسف', 'Eng. Nour El-Den Ghanem Yousef']);
  const roleShort = L(['مدير مشاريع · محكّم وخبير هندسي', 'Project Manager · Engineering Arbitrator']);
  const arrow = U.isAr() ? 'fa-arrow-left' : 'fa-arrow-right';
  const pt = o => (o && typeof o === 'object' ? L([o.ar, o.en || o.ar]) : (o || ''));
  const byCat = cats.map(c => [c, projects.filter(p => p.category === c.id).length]).filter(x => x[1]);

  /* HEADER (monogram arch) */
  U.qs('#pfHeader').innerHTML = `
    <a href="#main" class="visually-hidden-focusable">${L(['تخطَّ إلى المحتوى', 'Skip to content'])}</a>
    <header class="hdr" id="hdr"><div class="container"><div class="hdr-bar">
      <a href="#top" class="hdr-logo"><span class="mono-arch">${L(['ن', 'N'])}</span><span class="ln"><b>${e(name)}</b><small>${roleShort}</small></span></a>
      <nav class="hdr-nav" aria-label="${L(['أقسام الصفحة', 'Page sections'])}"><ul>${nav.map(n => `<li><a href="${n[0]}">${L(n[1])}</a></li>`).join('')}<li class="nav-indicator" aria-hidden="true"></li></ul></nav>
      <div class="hdr-actions">
        <button class="hdr-icon" data-lang-toggle aria-label="Language"><span data-lang-label>${U.isAr() ? 'EN' : 'ع'}</span></button>
        <a href="#portfolio" class="btn-x orange sm hide-md"><span>${L(['البورتفوليو', 'Portfolio'])}</span><span class="ic"><i class="fa-solid fa-download"></i></span></a>
        <button class="burger" id="burger" aria-label="${L(['القائمة', 'Menu'])}" aria-expanded="false" aria-controls="mmenu"><span></span><span></span><span></span></button>
      </div>
    </div></div></header>
    <div class="mmenu" id="mmenu" aria-hidden="true"><div class="mmenu-inner">
      <ol>${nav.concat([['#portfolio', ['البورتفوليو', 'Portfolio']], ['#contact', ['تواصل', 'Contact']]]).map(n => `<li><a href="${n[0]}" onclick="document.getElementById('burger').click()">${L(n[1])}</a></li>`).join('')}</ol>
      <div class="m-foot"><a href="tel:${P.tel}" class="ltr">${P.phone}</a><a href="mailto:${P.email}">${P.email}</a></div>
    </div></div>`;

  /* HERO — one studio portrait in a tall arch */
  U.qs('#top').innerHTML = `
    <div class="container"><div class="hero-grid pf-hero">
      <div>
        <div class="pf-role" data-hero-fade><i class="fa-solid fa-scale-balanced"></i>${L(['مدير مشاريع · محكّم وخبير هندسي', 'Project Manager · Engineering Arbitrator & Expert'])}</div>
        <h1>${U.titleLines(L(['م. نور الدين\n*غانم* يوسف', 'Eng. Nour El-Den\n*Ghanem* Yousef']))}</h1>
        <p class="lead-2" data-hero-fade style="max-width:610px">${L(['20 عاماً في إدارة وتنفيذ مشاريع البناء الكبرى بالمملكة، منها 6 سنوات مدير مشاريع في مكتب إدارة المشاريع PMO بشركة نسيج - ريتال. محكّم وخبير هندسي في القضايا والنزاعات الهندسية، والمدير العام لشركة الترا بروجرس للمقاولات العامة.', '20 years managing and delivering major construction projects in KSA, including 6 years as Project Manager in the Nesaj - Retal PMO. An arbitrator and engineering expert in construction disputes, and General Manager of Ultra Progress General Contracting.'])}</p>
        <div class="hero-actions" data-hero-fade>
          <a href="https://wa.me/${P.wa}" target="_blank" rel="noopener" class="btn-x" data-magnetic=".2"><span>${L(['تواصل عبر واتساب', 'WhatsApp me'])}</span><span class="ic"><i class="fa-brands fa-whatsapp"></i></span></a>
          <a href="${U.url(P.deck)}" download class="btn-x ghost"><span>${L(['تحميل البورتفوليو', 'Download portfolio'])}</span><span class="ic"><i class="fa-solid fa-file-powerpoint"></i></span></a>
        </div>
        <div class="hero-mini" data-hero-fade>${P.stats.map(s => `<div class="hm"><b>${sup(s[0], s[1])}</b><span>${L(s[2])}</span></div>`).join('')}</div>
      </div>
      <div class="hero-media pf-portrait">
        <div class="arch-wrap" data-hero-img>
          <div class="arch pf-arch"><img src="${IMG('nour/portrait.jpg')}" alt="${e(name)}" fetchpriority="high"></div>
          <div class="arch-outline" aria-hidden="true"></div>
        </div>
        <div class="spin-badge" data-hero-pop aria-hidden="true">
          <svg viewBox="0 0 130 130"><defs><path id="circN" d="M65,65 m-52,0 a52,52 0 1,1 104,0 a52,52 0 1,1 -104,0"/></defs><text><textPath href="#circN">ARBITRATOR · ENGINEERING EXPERT · PMP ·</textPath></text></svg>
          <span class="sb-core"><span class="mono-arch">${L(['ن', 'N'])}</span></span>
        </div>
        <div class="float-card glass pf-badge" data-hero-pop><span class="fc-ic"><i class="fa-solid fa-scale-balanced"></i></span><div><b class="pf-fc-t">${L(['محكّم وخبير هندسي', 'Arbitrator & Expert'])}</b><span>${L(['للقضايا والنزاعات الهندسية', 'Engineering disputes'])}</span></div></div>
        <div class="float-card glass pf-badge-2" data-hero-pop><img src="${IMG('brand/logo-dark.png')}" alt="Ultra Progress" class="pf-logo"><div><b class="pf-fc-t">${L(['المدير العام', 'General Manager'])}</b><span>${L(['الترا بروجرس للمقاولات', 'Ultra Progress Contracting'])}</span></div></div>
      </div>
    </div></div>`;

  /* ABOUT */
  U.qs('#about').innerHTML = `<div class="container"><div class="row g-5 align-items-center">
    <div class="col-lg-6" data-reveal>
      ${kick('01', L(['نبذة مهنية', 'Profile']))}
      <h2 class="title-lg">${L(['من <span class="accent-word">إدارة المشاريع</span> إلى الفصل في نزاعاتها', 'From <span class="accent-word">managing projects</span> to resolving their disputes'])}</h2>
      <p class="lead-2">${L(['مهندس ومدير مشاريع معتمد PMP و RMP، واستشاري بالهيئة السعودية للمهندسين، وعضو اتحاد المهندسين العرب. خبرته الطويلة في إدارة المحافظ الإنشائية الكبرى — من التخطيط والتعاقد حتى التسليم — تمنحه رؤية عملية دقيقة يعتمد عليها في التحكيم وإعداد تقارير الخبرة الهندسية.', 'A PMP and RMP certified engineer and project manager, a Consultant at the Saudi Council of Engineers and a member of the Federation of Arab Engineers. Long experience running major construction portfolios — from planning and contracting to handover — gives him the practical, precise view he brings to arbitration and engineering expert reports.'])}</p>
      <div class="facts">
        <div><i class="fa-solid fa-briefcase"></i><span><small>${L(['المنصب الحالي', 'Current role'])}</small><b>${L(['المدير العام — الترا بروجرس', 'GM — Ultra Progress'])}</b></span></div>
        <div><i class="fa-solid fa-scale-balanced"></i><span><small>${L(['التحكيم', 'Arbitration'])}</small><b>${L(['محكّم وخبير هندسي', 'Arbitrator & engineering expert'])}</b></span></div>
        <div><i class="fa-solid fa-diagram-project"></i><span><small>${L(['الخبرة السابقة', 'Previously'])}</small><b>${L(['مدير مشاريع PMO — نسيج - ريتال', 'Project Manager, PMO — Nesaj - Retal'])}</b></span></div>
        <div><i class="fa-solid fa-certificate"></i><span><small>${L(['الشهادات المهنية', 'Certifications'])}</small><b>PMP · RMP (PMI)</b></span></div>
        <div><i class="fa-solid fa-earth-asia"></i><span><small>${L(['الخبرة الجغرافية', 'Geographic experience'])}</small><b>${L(['السعودية · مصر', 'Saudi Arabia · Egypt'])}</b></span></div>
        <div><i class="fa-solid fa-language"></i><span><small>${L(['اللغات', 'Languages'])}</small><b>${L(['العربية · الإنجليزية', 'Arabic · English'])}</b></span></div>
      </div>
    </div>
    <div class="col-lg-6"><div class="bento" data-stagger=".08">
      <div class="b-projects" style="grid-column:span 6"><span class="b-ic"><i class="fa-solid fa-helmet-safety"></i></span><div><div class="b-num">${sup(20, '+')}</div><div class="b-lbl">${L(['سنة في قطاع البناء', 'Years in construction'])}</div></div></div>
      <div style="grid-column:span 6"><span class="b-ic"><i class="fa-solid fa-scale-balanced"></i></span><div><div class="b-num">${sup(projects.length, '')}</div><div class="b-lbl">${L(['مشروعاً للترا بروجرس تحت إدارته', 'Ultra Progress projects he led'])}</div></div></div>
      <div class="b-vision" style="grid-column:span 12"><div class="kicker mb-2"><span class="k-num">∗</span><span>${L(['معروف بـ', 'Recognized for'])}</span></div><ul class="ticks" style="columns:2;column-gap:24px">${P.recognized.map(r => `<li>${L(r)}</li>`).join('')}</ul></div>
    </div></div>
  </div></div>`;

  /* ARBITRATION & EXPERT WITNESS */
  U.qs('#arbitration').innerHTML = `<div class="ghost-word" style="top:20px;inset-inline-end:-2%" aria-hidden="true">EXPERT</div><div class="container position-relative">
    <div class="sec-head split" data-reveal><div>${kick('02', L(['التحكيم والخبرة الهندسية', 'Arbitration & expert witness']))}<h2 class="title-lg mb-0">${L(['محكّم وخبير هندسي في <span class="accent-word">القضايا الهندسية</span>', 'Arbitrator and engineering expert in <span class="accent-word">construction disputes</span>'])}</h2></div>
      <p class="lead-2 mb-0" style="max-width:470px">${L(['رأي فني محايد ومسبّب، مبني على خبرة ميدانية عشرين عاماً في المشاريع، يساعد هيئات التحكيم والمحاكم والأطراف على الوصول إلى قرار عادل.', 'A neutral, reasoned technical opinion — built on twenty years on real projects — that helps tribunals, courts and parties reach a fair decision.'])}</p></div>
    <div class="row g-4" data-stagger=".08">${P.arb.map((a, i) => `<div class="col-md-6 col-lg-4"><div class="card-x"><span class="cx-num">0${i + 1}</span><span class="cx-icon"><i class="${a[0]}"></i></span><h4>${L(a[1])}</h4><p>${L(a[2])}</p></div></div>`).join('')}</div>
    <div class="arb-steps" data-stagger=".1">${P.arbSteps.map((s, i) => `<div class="as"><span class="as-n">0${i + 1}</span><b>${L(s[0])}</b><small>${L(s[1])}</small></div>`).join('')}</div>
  </div>`;

  /* EXPERTISE */
  U.qs('#expertise').innerHTML = `<div class="container">
    <div class="sec-head" data-reveal>${kick('03', L(['مجالات الخبرة', 'Expertise']))}<h2 class="title-lg mb-0">${L(['إدارة مشاريع <span class="accent-word">لكل قطاع</span>', 'Project delivery <span class="accent-word">across sectors</span>'])}</h2></div>
    <div class="row g-4" data-stagger=".08">${P.sectors.map((s, i) => `<div class="col-md-6 col-lg"><div class="card-x"><span class="cx-num">0${i + 1}</span><span class="cx-icon"><i class="${s[0]}"></i></span><h4>${L(s[1])}</h4></div></div>`).join('')}</div>
    <div class="row g-4 mt-4 align-items-center">
      <div class="col-lg-4" data-reveal><h3 class="title-md mb-2">${L(['حلول فعّالة التكلفة', 'Cost-effective solutions'])}</h3><p class="mb-0">${L(['موهبة استثنائية في ابتكار حلول تؤدي إلى:', 'Extraordinary talent producing solutions that lead to:'])}</p></div>
      <div class="col-lg-8"><div class="row g-3" data-stagger=".1">${P.results.map(r => `<div class="col-md-4"><div class="pill-x"><span class="px-ic"><i class="${r[0]}"></i></span><b>${L(r[1])}</b></div></div>`).join('')}</div></div>
    </div>
  </div>`;

  /* EXPERIENCE */
  U.qs('#experience').innerHTML = `<div class="container" style="max-width:1100px">
    <div class="sec-head" data-reveal>${kick('04', L(['المسيرة المهنية', 'Career']))}<h2 class="title-lg mb-0">${L(['20 عاماً من <span class="accent-word">التسليم</span> والقيادة', '20 years of <span class="accent-word">delivery</span> and leadership'])}</h2></div>
    <div class="tl xp"><div class="tl-line"><span></span></div>
      ${P.xp.map(x => `<div class="tl-item${x.current ? ' is-now' : ''}" data-reveal>
        <span class="tl-year">${L(x.y)}</span>
        <div class="xp-head"><h4>${L(x.role)}</h4>${x.current ? `<span class="now-tag">${L(['الحالي', 'Current'])}</span>` : ''}</div>
        <div class="xp-co"><b>${L(x.co)}</b></div>
        <ul class="ticks">${x.pts.map(p => `<li>${L(p)}</li>`).join('')}</ul>
        ${x.projects.length ? `<div class="chips">${x.projects.map(p => `<span class="chip"><i class="fa-solid fa-building"></i>${L(p)}</span>`).join('')}</div>` : ''}
        ${x.current ? `<div class="chips">${projects.map(p => `<span class="chip"><i class="fa-solid fa-building"></i>${e(pt(p.title))}</span>`).join('')}</div>` : ''}
      </div>`).join('')}
    </div>
  </div>`;

  /* ULTRA PROGRESS — current company */
  U.qs('#upc').innerHTML = `<div class="ghost-word" style="bottom:10px;inset-inline-start:-2%" aria-hidden="true">ULTRA PROGRESS</div><div class="container position-relative">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6" data-reveal>
        ${kick('05', L(['المنصب الحالي', 'Current role']))}
        <div class="upc-logo"><img src="${IMG('brand/logo-light.png')}" alt="Ultra Progress Contracting"></div>
        <h2 class="title-lg">${L(['المدير العام لشركة <span class="accent-word">الترا بروجرس</span> للمقاولات العامة', 'General Manager of <span class="accent-word">Ultra Progress</span> General Contracting'])}</h2>
        <p class="lead-2">${L(['جميع مشاريع الشركة نُفّذت تحت إدارته وقيادته المباشرة — بمنهجية مكتب إدارة المشاريع: حوكمة واضحة، وتخطيط دقيق، ومتابعة للتكلفة والجودة في كل مشروع، من المقاولات العامة إلى أعمال MEP والطاقة الشمسية.', 'Every company project was delivered under his direct management — with a PMO mindset: clear governance, precise planning and close control of cost and quality, from general contracting to MEP and solar.'])}</p>
        <a href="${U.url('')}" target="_blank" rel="noopener" class="btn-x orange"><span>${L(['موقع الشركة', 'Company website'])}</span><span class="ic"><i class="fa-solid fa-arrow-up-right-from-square"></i></span></a>
      </div>
      <div class="col-lg-6"><div class="upc-stats" data-stagger=".08">
        <div class="us big"><b>${sup(projects.length, '')}</b><span>${L(['مشروعاً نفّذتها الشركة تحت إدارته', 'Company projects delivered under his management'])}</span></div>
        <div class="us"><b>${sup(projects.filter(p => p.status === 'completed').length, '')}</b><span>${L(['مكتمل', 'Completed'])}</span></div>
        <div class="us"><b>${sup(projects.filter(p => p.status !== 'completed').length, '')}</b><span>${L(['قيد التنفيذ', 'Ongoing'])}</span></div>
        ${byCat.map(x => `<div class="us sm"><b>${x[1]}</b><span>${e(pt(x[0].label))}</span></div>`).join('')}
      </div></div>
    </div>
  </div>`;

  /* PROJECTS — every published UPC project, live from the CMS */
  const card = p => `<a class="pf-proj" href="${U.url('projects/' + encodeURIComponent(p.id))}" data-cat="${e(p.category)}">
      <span class="pp-img"><img src="${U.url(p.cover || (p.images || [])[0] || '')}" alt="" loading="lazy"><span class="pp-st ${p.status === 'completed' ? 'done' : 'live'}">${p.status === 'completed' ? L(['مكتمل', 'Completed']) : L(['قيد التنفيذ', 'Ongoing'])}</span></span>
      <span class="pp-b"><small>${e(pt((cats.find(c => c.id === p.category) || {}).label))}</small><b>${e(pt(p.title))}</b><span><i class="fa-solid fa-location-dot"></i> ${e(pt(p.location))}</span></span>
      <span class="pp-go"><i class="fa-solid ${arrow}"></i></span></a>`;
  U.qs('#projects').innerHTML = `<div class="container">
    <div class="cert-tools"><div data-reveal>${kick('06', L(['مشاريع الترا بروجرس', 'Ultra Progress projects']))}<h2 class="title-lg mb-0">${L(['كل مشاريع الشركة <span class="accent-word">تحت إدارته</span>', 'Every company project <span class="accent-word">under his management</span>'])}</h2></div>
      <div class="seg" role="tablist">${[['all', { ar: 'الكل', en: 'All' }]].concat(byCat.map(x => [x[0].id, x[0].label])).map((c, i) => `<button class="${i ? '' : 'active'}" data-pf="${e(c[0])}">${e(pt(c[1]))} <span class="cnt">${c[0] === 'all' ? projects.length : projects.filter(p => p.category === c[0]).length}</span></button>`).join('')}</div></div>
    <div class="pf-projs" id="nourProjects">${projects.map(card).join('')}</div>
    <h3 class="title-md mt-sec mb-3" data-reveal>${L(['مشاريع سابقة أدارها قبل الترا بروجرس', 'Earlier projects he managed before Ultra Progress'])}</h3>
    <div class="chips" data-reveal>${P.xp.flatMap(x => x.projects).map(p => `<span class="chip"><i class="fa-solid fa-check"></i>${L(p)}</span>`).join('')}</div>
  </div>`;
  U.qsa('[data-pf]').forEach(b => b.addEventListener('click', () => {
    U.qsa('[data-pf]').forEach(x => x.classList.toggle('active', x === b));
    U.qsa('#nourProjects .pf-proj').forEach(c => { c.style.display = b.dataset.pf === 'all' || c.dataset.cat === b.dataset.pf ? '' : 'none'; });
  }));

  /* EDUCATION + MEMBERSHIPS + COURSES */
  U.qs('#education').innerHTML = `<div class="container">
    <div class="sec-head" data-reveal>${kick('07', L(['المؤهلات', 'Qualifications']))}<h2 class="title-lg mb-0">${L(['تعليم أكاديمي و<span class="accent-word">اعتمادات دولية</span>', 'Academic education & <span class="accent-word">international credentials</span>'])}</h2></div>
    <div class="row g-4" data-stagger=".08">${P.education.map(d => `<div class="col-md-6 col-lg-4"><div class="card-x"><span class="cx-num">${d[0]}</span><span class="cx-icon"><i class="${d[3]}"></i></span><h4>${L(d[1])}</h4><p>${L(d[2])}</p></div></div>`).join('')}</div>
    <h3 class="title-md mt-sec mb-4" data-reveal>${L(['العضويات المهنية', 'Professional memberships'])}</h3>
    <div class="docs-grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))" data-stagger=".08">${P.memberships.map(m => `<div class="doc-card"><div class="dc-top"><span class="dc-lbl"><i class="${m[2]}"></i>${L(m[0])}</span><button class="copy-btn" data-copy="${m[1]}" aria-label="copy"><i class="fa-regular fa-copy"></i></button></div><div class="dc-val">${m[1]}</div></div>`).join('')}</div>
    <h3 class="title-md mt-sec mb-4" data-reveal>${L(['الدورات التدريبية', 'Training courses'])}</h3>
    <ul class="ticks" style="columns:3;column-gap:30px" data-reveal>${P.courses.map(c => `<li>${L(c)}</li>`).join('')}</ul>
  </div>`;

  /* CERTIFICATES (filterable, lightbox) */
  const ccats = [['all', ['الكل', 'All']], ['pro', ['مهنية', 'Professional']], ['edu', ['أكاديمية', 'Academic']], ['train', ['تدريبية', 'Training']]];
  const certCard = c => `<a class="cert-card glightbox" href="${IMG('nour/certs/' + c[0] + '.jpg')}" data-gallery="nour" data-title="${e(L(c[2]))}" data-cat="${c[1]}">
      <span class="cc-th"><img src="${IMG('nour/certs/' + c[0] + '.jpg')}" alt="" loading="lazy"></span>
      <span class="cc-b"><b>${e(L(c[2]))}</b>${c[3] ? `<span>${e(c[3])}</span>` : ''}<small>${L(ccats.find(x => x[0] === c[1])[1])}</small></span>
      <span class="cc-z"><i class="fa-solid fa-magnifying-glass-plus"></i></span></a>`;
  U.qs('#certificates').innerHTML = `<div class="container">
    <div class="cert-tools"><div data-reveal>${kick('08', L(['الشهادات', 'Certificates']))}<h2 class="title-lg mb-0">${L(['وثائق <span class="accent-word">موثّقة</span>', '<span class="accent-word">Verified</span> documents'])}</h2></div>
      <div class="seg" role="tablist">${ccats.map((c, i) => `<button class="${i ? '' : 'active'}" data-cf="${c[0]}">${L(c[1])} <span class="cnt">${c[0] === 'all' ? P.certs.length : P.certs.filter(x => x[1] === c[0]).length}</span></button>`).join('')}</div></div>
    <div class="cert-list wide" id="nourCerts">${P.certs.map(certCard).join('')}</div>
  </div>`;
  U.qsa('[data-cf]').forEach(b => b.addEventListener('click', () => {
    U.qsa('[data-cf]').forEach(x => x.classList.toggle('active', x === b));
    U.qsa('#nourCerts .cert-card').forEach(c => { c.style.display = b.dataset.cf === 'all' || c.dataset.cat === b.dataset.cf ? '' : 'none'; });
  }));

  /* PORTFOLIO DOWNLOAD */
  U.qs('#portfolio').innerHTML = `<div class="container"><div class="pf-dl" data-reveal>
    <div class="pf-dl-art" aria-hidden="true"><img src="${IMG('nour/deck-cover.jpg')}" alt=""><span class="pf-dl-tag">PPTX</span></div>
    <div class="pf-dl-b">
      ${kick('09', L(['البورتفوليو', 'Portfolio']))}
      <h2 class="title-lg mb-2">${L(['البورتفوليو <span class="accent-word">الكامل</span> في عرض تقديمي', 'The <span class="accent-word">complete</span> portfolio as a deck'])}</h2>
      <p class="lead-2">${L(['عرض تقديمي بهوية الشركة: النبذة، التحكيم والخبرة الهندسية، المسيرة المهنية، مشاريع الترا بروجرس بالصور، المؤهلات والاعتمادات.', 'A branded deck: profile, arbitration & expert services, career, Ultra Progress projects with photos, qualifications and accreditations.'])}</p>
      <div class="hero-actions mt-3">
        <a href="${U.url(P.deck)}" download class="btn-x orange"><span>${L(['تحميل PowerPoint', 'Download PowerPoint'])}</span><span class="ic"><i class="fa-solid fa-file-powerpoint"></i></span></a>
        <a href="${U.url(P.deckPdf)}" target="_blank" rel="noopener" class="btn-x ghost"><span>${L(['عرض PDF', 'View PDF'])}</span><span class="ic"><i class="fa-solid fa-file-pdf"></i></span></a>
      </div>
    </div>
  </div></div>`;

  /* CONTACT */
  U.qs('#contact').innerHTML = `<div class="big-marquee" aria-hidden="true"><div class="marquee-track"><span>PROJECT MANAGER · ARBITRATOR · ENGINEERING EXPERT ·</span><span>PROJECT MANAGER · ARBITRATOR · ENGINEERING EXPERT ·</span></div></div>
    <div class="container"><div data-reveal>${kick('10', L(['تواصل', 'Contact']))}
      <h2 class="title-lg mb-2">${L(['لنتحدث عن <span class="accent-word">مشروعك</span> أو قضيتك', "Let's talk about your <span class='accent-word'>project</span> or case"])}</h2>
      <p class="lead-2 mb-0" style="max-width:640px">${L(['متاح للتحكيم وإعداد تقارير الخبرة الهندسية، ولإدارة المشاريع وتنفيذها عبر الترا بروجرس للمقاولات العامة.', 'Available for arbitration and engineering expert reports, and for project management and delivery through Ultra Progress General Contracting.'])}</p></div>
      <div class="pf-contact" data-stagger=".1">
        <a href="tel:${P.tel}"><i class="fa-solid fa-phone"></i><span><small>${L(['الجوال', 'Mobile'])}</small><b class="ltr">${P.phone}</b></span></a>
        <a href="https://wa.me/${P.wa}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i><span><small>WhatsApp</small><b>${L(['راسلني مباشرة', 'Message me'])}</b></span></a>
        <a href="mailto:${P.email}"><i class="fa-solid fa-envelope"></i><span><small>${L(['البريد الإلكتروني', 'Email'])}</small><b>${P.email}</b></span></a>
      </div>
    </div>`;

  U.qs('#pfFooter').innerHTML = `<footer class="pf-foot"><div class="container"><span>© ${new Date().getFullYear()} ${e(name)}</span><span>${L(['مدير مشاريع · محكّم وخبير هندسي · المدير العام — الترا بروجرس للمقاولات العامة', 'Project Manager · Engineering Arbitrator & Expert · GM — Ultra Progress General Contracting'])}</span></div></footer>
    <a class="fab-wa" href="https://wa.me/${P.wa}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
    <button class="to-top" id="toTop" aria-label="top"><svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="23"/></svg><i class="fa-solid fa-arrow-up"></i></button>`;
});
@endverbatim
</script>
@endpush
