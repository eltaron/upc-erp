@extends('layouts.app')

@section('title', 'تقارير مالية | UPC ERP')
@section('body')data-scope="erp" data-page="finance-reports"@endsection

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
  UPC.app.boot({ title: { ar: 'تقارير مالية', en: 'Finance reports' } }).then(() => UPC.app.render(() => OPS.financeReports()));
  @endverbatim
</script>
@endpush
