@extends('layouts.site')

@php
  $locHead = trim(explode('—', (string) $project->location)[0]);
  $pTitle = trim(($project->title ?: '').($locHead !== '' && ! str_contains((string) $project->title, $locHead) ? ' — '.$locHead : ''));
  $pOg = file_exists(public_path('assets/img/og/projects/'.$project->slug.'.jpg')) ? asset('assets/img/og/projects/'.$project->slug.'.jpg') : asset($project->cover ?: 'assets/img/og/company.jpg');
  $pDesc = $project->description ?: ($project->scope ?: '');
@endphp
@section('title', $pTitle.' | '.tr('الترا بروجرس للمقاولات', 'Ultra Progress Contracting'))
@section('description', $pDesc)
@section('og_image', $pOg)
@section('og_type', 'article')
@push('jsonld')
<script type="application/ld+json">{!! json_encode([
  '@context' => 'https://schema.org',
  '@graph' => [
    array_filter([
      '@type' => 'CreativeWork',
      '@id' => url()->current().'#project',
      'name' => $project->title,
      'description' => $pDesc ?: null,
      'url' => url()->current(),
      'image' => $project->images->pluck('path')->prepend($project->cover)->filter()->unique()->take(8)->map(fn ($i) => asset($i))->values()->all(),
      'genre' => $project->scope ?: null,
      'locationCreated' => $project->location ? ['@type' => 'Place', 'name' => $project->location, 'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'SA']] : null,
      'sourceOrganization' => ['@id' => url('/').'#organization'],
      'creator' => ['@id' => url('/').'#organization'],
      'funder' => $project->client ? ['@type' => 'Organization', 'name' => $project->client] : null,
      'dateCreated' => $project->year ?: null,
      'creativeWorkStatus' => $project->status === 'completed' ? tr('منجز', 'Completed') : ($project->status ? tr('قيد التنفيذ', 'In progress') : null),
    ]),
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
      ['@type' => 'ListItem', 'position' => 1, 'name' => tr('الرئيسية', 'Home'), 'item' => url('/')],
      ['@type' => 'ListItem', 'position' => 2, 'name' => tr('مشاريعنا', 'Projects'), 'item' => route('site.projects')],
      ['@type' => 'ListItem', 'position' => 3, 'name' => $project->title, 'item' => url()->current()],
    ]],
  ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('body')data-page="projects" data-title-en="Project | Ultra Progress Contracting"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>
    <div id="body"></div>
    <div id="cta"></div>
  </main>

  <div id="site-footer"></div>

  
  
  
  
  
  
  
  
  
@endsection

@push('scripts')
<script>
@verbatim
  UPC.page(function () {
    const U = UPC, ui = U.ui, t = U.t, e = U.esc;
    const all = ui.projects(), id = U.param('id');
    const i = all.findIndex(p => String(p.id) === String(id)), p = all[i];

    if (!p) {
      U.qs('#hero').innerHTML = ui.pageHero({ num: '404', kicker: U.tr('مشاريعنا', 'Projects'), title: U.tr('المشروع غير *موجود*', 'Project not *found*'), text: U.tr('ربما تم نقل المشروع أو إخفاؤه. تصفح جميع مشاريعنا.', 'The project may have been moved or hidden. Browse all our projects.'), crumbs: [{ label: U.tr('مشاريعنا', 'Projects'), href: 'projects' }] });
      U.qs('#body').innerHTML = `<section class="section pt-0"><div class="container">${ui.btn('projects', U.tr('كل المشاريع', 'All projects'))}</div></section>`;
      U.qs('#cta').innerHTML = '';
      return;
    }
    document.title = t(p.title) + ' | ' + U.tr('الترا بروجرس للمقاولات', 'Ultra Progress Contracting');

    U.qs('#hero').innerHTML = ui.pageHero({
      num: String(i + 1).padStart(2, '0'), kicker: e(ui.cat(p.category) + (p.status ? ' · ' + ui.status(p.status) : '')),
      title: t(p.title), text: e(t(p.scope)),
      images: [(p.images || [])[1], p.cover || (p.images || [])[0], (p.images || [])[2]].filter(Boolean),
      crumbs: [{ label: U.tr('مشاريعنا', 'Projects'), href: 'projects' }, { label: e(t(p.title)) }],
      index: [String(i + 1).padStart(2, '0'), String(all.length).padStart(2, '0')]
    });

    const row = (ic, lbl, val) => val ? `<div class="row-m"><dt><i class="${ic}"></i>${lbl}</dt><dd>${val}</dd></div>` : '';
    const imgs = Array.from(new Set([p.cover, ...(p.images || [])].filter(Boolean)));
    const prev = all[(i - 1 + all.length) % all.length], next = all[(i + 1) % all.length];
    const related = all.filter(x => x.category === p.category && String(x.id) !== String(p.id)).slice(0, 3);
    const navCard = (x, cls, lbl) => `<a class="${cls}" href="project?id=${encodeURIComponent(x.id)}"><img src="${e(ui.img(x.cover || (x.images || [])[0]))}" alt="" loading="lazy"><span><small>${lbl}</small><b>${e(t(x.title))}</b></span></a>`;

    U.qs('#body').innerHTML = `
      <section class="section" style="padding-top:calc(var(--section-y) * .4)">
        <div class="container"><div class="pd-grid">
          <aside class="pd-meta" data-reveal><dl>
            ${row('fa-solid fa-user-tie', U.tr('العميل', 'Client'), e(t(p.client)))}
            ${row('fa-solid fa-location-dot', U.tr('الموقع', 'Location'), e(t(p.location)))}
            ${row('fa-solid fa-layer-group', U.tr('التصنيف', 'Category'), e(ui.cat(p.category)))}
            ${row('fa-solid fa-screwdriver-wrench', U.tr('نطاق العمل', 'Scope'), e(t(p.scope)))}
            ${row('fa-solid fa-signal', U.tr('الحالة', 'Status'), p.status ? `<span class="badge-soft ${p.status === 'completed' ? 'badge-navy' : ''}">${ui.status(p.status)}</span>` : '')}
            ${row('fa-regular fa-calendar', U.tr('السنة', 'Year'), p.year ? `<span class="num">${e(p.year)}</span>` : '')}
            ${row('fa-regular fa-images', U.tr('الصور', 'Photos'), `<span class="num">${imgs.length}</span>`)}
          </dl></aside>
          <div>
            <div data-reveal>
              <div class="kicker"><span class="k-num">◇</span><span>${U.tr('عن المشروع', 'About the project')}</span></div>
              <p class="lead-2" style="font-size:clamp(1.1rem,1.6vw,1.35rem);color:var(--navy)">${e(t(p.desc))}</p>
              <p class="lead-2">${U.tr('نفخر في شركة الترا بروجرس للمقاولات بأن نكون جزءاً من قصة نجاح هذا المشروع، الذي يعكس قدراتنا الفنية وقيمنا في النزاهة والابتكار والتركيز على رضا العميل.', 'At Ultra Progress Contracting we are proud to be part of this project’s success story — reflecting our technical capabilities and our values of integrity, innovation and client satisfaction.')}</p>
              <div class="d-flex gap-3 flex-wrap mt-4">${ui.btn('contact', U.tr('ناقش مشروعاً مشابهاً', 'Discuss a similar project'), null, 'orange')}${ui.btn('projects?cat=' + encodeURIComponent(p.category), U.tr('مشاريع مشابهة', 'Similar projects'), 'fa-solid fa-layer-group', 'ghost')}</div>
            </div>
          </div>
        </div></div>
      </section>

      <section class="section section-sand pattern-bg">
        <div class="container">
          <div class="sec-head split"><div data-reveal>
            <div class="kicker"><span class="k-num">${String(imgs.length).padStart(2, '0')}</span><span>${U.tr('معرض الصور', 'Gallery')}</span></div>
            <h2 class="title-lg mb-0">${U.tr('من <span class="accent-word">الموقع</span>', 'From the <span class="accent-word">site</span>')}</h2>
          </div></div>
          <div class="masonry pd-gal" data-stagger=".04">${imgs.map((s, k) => `<a class="glightbox" href="${e(ui.img(s))}" data-gallery="p" data-cursor="${U.tr('تكبير', 'Zoom')}"><img src="${e(ui.img(s))}" alt="${e(t(p.title))} ${k + 1}" loading="lazy"></a>`).join('')}</div>
        </div>
      </section>

      <section class="section" style="padding-bottom:calc(var(--section-y) * .6)">
        <div class="container">
          <div class="pd-nav" data-reveal>${navCard(prev, 'prev', U.tr('المشروع السابق', 'Previous project'))}${navCard(next, 'next', U.tr('المشروع التالي', 'Next project'))}</div>
          ${related.length ? `<div class="sec-head mt-sec" data-reveal><div class="kicker"><span class="k-num">◇</span><span>${U.tr('مشاريع ذات صلة', 'Related projects')}</span></div><h2 class="title-md mb-0">${e(ui.cat(p.category))}</h2></div>
          <div class="proj-grid">${related.map(ui.projectCard).join('')}</div>` : ''}
        </div>
      </section>`;

    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
