{{-- One account package card: dual-market prices (SA SAR + EG EGP). --}}
@php
    $sa = $plan->resolvedPrice('SA');
    $eg = $plan->resolvedPrice('EG');
    $featured = $plan->account_type === 'combined';
@endphp
<article class="card plan {{ $featured ? 'featured' : '' }}">
  @if($featured)<span class="tag">{{ tr('الأشمل', 'Most complete') }}</span>@endif
  <h3>{{ $plan->name_ar ?: $plan->name }}</h3>
  <p class="en" dir="ltr" style="text-align:start">{{ $plan->name }}</p>
  <p>{{ $plan->description_ar ?: $plan->description }}</p>
  <p class="price">{{ number_format($sa['amount']) }} {{ $sa['currency'] }} <small>/ {{ tr('شهرياً', 'month') }} · {{ tr('السعودية', 'Saudi Arabia') }}</small></p>
  <p class="price2">{{ number_format($eg['amount']) }} {{ $eg['currency'] }} / {{ tr('شهرياً', 'month') }} · {{ tr('مصر', 'Egypt') }}</p>
  @if($plan->features)
    <ul>
      @foreach(array_slice($plan->features, 0, 4) as $feature)
        <li>{{ is_array($feature) ? ($feature['ar'] ?? $feature['en'] ?? '') : $feature }}</li>
      @endforeach
    </ul>
  @endif
  <div class="foot">
    <a class="btn small" href="{{ route('saas.signup', ['plan' => $plan->slug]) }}">{{ tr('سجّل الآن', 'Sign up') }}</a>
    <a class="btn small dark" href="{{ route('saas.packages.show', $plan->slug) }}">{{ tr('التفاصيل', 'Details') }}</a>
  </div>
</article>
