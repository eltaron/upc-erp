@extends('layouts.app')

@section('title', 'التقارير | UPC ERP')
@section('body')data-scope="erp" data-page="reports"@endsection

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
  UPC.app.boot({ title: { ar: 'التقارير', en: 'Reports' } }).then(() => UPC.app.render(() => OPS.reports()));
  @endverbatim
</script>
@endpush
