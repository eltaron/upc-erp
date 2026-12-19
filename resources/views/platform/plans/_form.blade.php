@csrf
@if (! $plan->exists)<input type="hidden" name="_create" value="1">@endif
<div class="row g-3">
  <div class="col-md-6"><label class="fl">{{ tr('اسم الخطة', 'Plan name') }} *</label><input class="fc" name="name" value="{{ old('name', $plan->name) }}" required></div>
  <div class="col-md-6"><label class="fl">Slug *</label><input class="fc" name="slug" dir="ltr" value="{{ old('slug', $plan->slug) }}" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required></div>
  <div class="col-md-3"><label class="fl">{{ tr('السعر الشهري', 'Monthly price') }} *</label><input class="fc" type="number" step="0.01" min="0" name="price_monthly" value="{{ old('price_monthly', $plan->price_monthly) }}" required></div>
  <div class="col-md-3"><label class="fl">{{ tr('العملة', 'Currency') }} *</label><input class="fc" name="currency" dir="ltr" maxlength="3" value="{{ old('currency', $plan->currency ?? 'SAR') }}" required></div>
  @foreach (config('saas.markets', []) as $marketCode => $marketConfig)
  <div class="col-md-3"><label class="fl">{{ tr('السعر الشهري', 'Monthly price') }} — {{ tr($marketConfig['name_ar'], $marketConfig['name']) }} ({{ $marketConfig['currency'] }})</label><input class="fc" type="number" step="0.01" min="0" name="prices[{{ $marketCode }}]" value="{{ old('prices.'.$marketCode, $plan->exists ? $plan->priceFor($marketCode)?->price_monthly : '') }}" placeholder="{{ tr('فارغ = سعر افتراضي', 'Blank = fallback') }}"></div>
  @endforeach
  <div class="col-md-3"><label class="fl">{{ tr('أيام التجربة', 'Trial days') }} *</label><input class="fc" type="number" min="0" max="365" name="trial_days" value="{{ old('trial_days', $plan->trial_days ?? 14) }}" required></div>
  <div class="col-md-3"><label class="fl">{{ tr('الترتيب', 'Sort') }}</label><input class="fc" type="number" min="0" name="sort" value="{{ old('sort', $plan->sort ?? 0) }}"></div>
  <div class="col-md-3"><label class="fl">{{ tr('حد المستخدمين', 'User limit') }}</label><input class="fc" type="number" min="1" name="limit_users" value="{{ old('limit_users', $plan->limits['users'] ?? '') }}" placeholder="∞"></div>
  <div class="col-md-3"><label class="fl">{{ tr('حد عملاء البوابة', 'Portal client limit') }}</label><input class="fc" type="number" min="1" name="limit_clients" value="{{ old('limit_clients', $plan->limits['clients'] ?? '') }}" placeholder="∞"></div>
  <div class="col-md-3"><label class="fl">{{ tr('حد الوحدات', 'Unit limit') }}</label><input class="fc" type="number" min="1" name="limit_units" value="{{ old('limit_units', $plan->limits['units'] ?? '') }}" placeholder="∞"></div>
  <div class="col-md-3"><label class="fl">{{ tr('حد المشاريع', 'Project limit') }}</label><input class="fc" type="number" min="1" name="limit_projects" value="{{ old('limit_projects', $plan->limits['projects'] ?? '') }}" placeholder="∞"></div>
  <div class="col-md-3"><label class="fl">{{ tr('التخزين (MB)', 'Storage (MB)') }}</label><input class="fc" type="number" min="1" name="limit_storage_mb" value="{{ old('limit_storage_mb', $plan->limits['storage_mb'] ?? '') }}" placeholder="∞"></div>
  <div class="col-md-3 d-flex align-items-end gap-4 pb-2">
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active))> {{ tr('مفعّلة', 'Active') }}</label>
    <label><input type="checkbox" name="all_modules" value="1" @checked(old('all_modules', in_array('*', $plan->modules ?? [], true)))> {{ tr('كل الموديولات', 'All modules') }}</label>
  </div>
  <div class="col-12"><label class="fl">{{ tr('الموديولات المشمولة', 'Included modules') }}</label>
    <div class="mod-grid">
      @foreach ($modules as $module)
        <label><input type="checkbox" name="modules[]" value="{{ $module }}" @checked(in_array($module, old('modules', $plan->modules ?? []), true))> <span dir="ltr">{{ $module }}</span></label>
      @endforeach
    </div>
    <small class="muted">{{ tr('منح مجموعة مثل crm يغطي crm-leads إلخ. «كل الموديولات» تتجاوز الاختيارات.', 'A group grant like crm covers crm-leads etc. “All modules” overrides the checkboxes.') }}</small>
  </div>
</div>
