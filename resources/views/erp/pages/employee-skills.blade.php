@extends('layouts.app')

@section('title', 'المهارات والشهادات | UPC ERP')
@section('body')data-scope="erp" data-page="employee-skills"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-ops.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/ops.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'المهارات والشهادات', en: 'Skills & certifications' } }).then(() => UPC.app.render(() => OPS.page('employee-skills')));
@endverbatim
</script>
@endpush
