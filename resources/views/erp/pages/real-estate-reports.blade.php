@extends('layouts.app')

@section('title', 'تقارير عقارية | UPC ERP')
@section('body')data-scope="erp" data-page="real-estate-reports"@endsection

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
  UPC.app.boot({ title: { ar: 'تقارير عقارية', en: 'Real-estate reports' } }).then(() => UPC.app.render(() => OPS.realEstateReports()));
  @endverbatim
</script>
@endpush
