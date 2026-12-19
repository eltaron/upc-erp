@extends('platform.layout')
@section('title', tr('تعديل شركة', 'Edit Tenant'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ $tenant->name }}</h3></div>
<form method="post" action="{{ route('platform.tenants.update', $tenant) }}" class="p-3">@csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-6"><label class="fl">{{ tr('اسم الشركة', 'Company name') }} *</label><input class="fc" name="name" value="{{ old('name', $tenant->name) }}" required></div>
    <div class="col-md-6"><label class="fl">Slug *</label><input class="fc" name="slug" dir="ltr" value="{{ old('slug', $tenant->slug) }}" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required></div>
    <div class="col-md-6"><label class="fl">{{ tr('الحالة', 'Status') }}</label>
      <select class="fc" name="status">@foreach (['active','suspended'] as $s)<option value="{{ $s }}" @selected(old('status', $tenant->status) === $s)>{{ $s }}</option>@endforeach</select></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="bt" type="submit">{{ tr('حفظ', 'Save') }}</button><a class="bt gh" href="{{ route('platform.tenants.show', $tenant) }}">{{ tr('إلغاء', 'Cancel') }}</a></div>
</form></div>
@endsection
