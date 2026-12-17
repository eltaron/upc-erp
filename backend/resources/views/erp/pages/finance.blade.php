@extends('layouts.app')

@section('title', 'النظرة المالية | UPC ERP')
@section('body')data-scope="erp" data-page="finance"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-ops.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset_v('assets/js/ops.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'النظرة المالية', en: 'Finance overview' } }).then(() => UPC.app.render(() => OPS.finance()));
  @endverbatim
</script>
@endpush
