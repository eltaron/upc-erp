@extends('layouts.app')

@section('title', 'الموظفون | UPC ERP')
@section('body')data-scope="erp" data-page="employees"@endsection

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
  UPC.app.boot({ title: { ar: 'الموظفون', en: 'Employees' } }).then(() => UPC.app.render(() => OPS.page('employees')));
  @endverbatim
</script>
@endpush
