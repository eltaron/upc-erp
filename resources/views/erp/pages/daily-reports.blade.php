@extends('layouts.app')

@section('title', 'التقارير اليومية | UPC ERP')
@section('body')data-scope="erp" data-page="daily-reports"@endsection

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
  UPC.app.boot({ title: { ar: 'التقارير اليومية', en: 'Daily reports' } }).then(() => UPC.app.render(() => OPS.page('daily-reports')));
  @endverbatim
</script>
@endpush
