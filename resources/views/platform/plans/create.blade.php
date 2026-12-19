@extends('platform.layout')
@section('title', tr('خطة جديدة', 'New Plan'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ tr('إنشاء خطة', 'Create plan') }}</h3></div>
<form method="post" action="{{ route('platform.plans.store') }}" class="p-3">
@include('platform.plans._form')
<div class="mt-4 d-flex gap-2"><button class="bt" type="submit">{{ tr('إنشاء', 'Create') }}</button><a class="bt gh" href="{{ route('platform.plans.index') }}">{{ tr('إلغاء', 'Cancel') }}</a></div>
</form></div>
@endsection
