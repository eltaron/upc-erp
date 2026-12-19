@extends('platform.layout')
@section('title', tr('تعديل خطة', 'Edit Plan'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ $plan->name }}</h3></div>
<form method="post" action="{{ route('platform.plans.update', $plan) }}" class="p-3">@method('PUT')
@include('platform.plans._form')
<div class="mt-4 d-flex gap-2"><button class="bt" type="submit">{{ tr('حفظ', 'Save') }}</button><a class="bt gh" href="{{ route('platform.plans.index') }}">{{ tr('إلغاء', 'Cancel') }}</a></div>
</form></div>
@endsection
