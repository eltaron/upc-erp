@extends('layouts.app')

@section('title', 'الرواتب | UPC ERP')
@section('body')data-scope="erp" data-page="payroll"@endsection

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
  UPC.app.boot({ title: { ar: 'الرواتب', en: 'Payroll' } }).then(() => UPC.app.render(() => OPS.payroll()));
  @endverbatim
</script>
@endpush
