@extends('layouts.app')

@section('title', 'الحضور والانصراف | UPC ERP')
@section('body')data-scope="erp" data-page="attendance"@endsection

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
  UPC.app.boot({ title: { ar: 'الحضور والانصراف', en: 'Attendance' } }).then(() => UPC.app.render(() => OPS.attendance()));
  @endverbatim
</script>
@endpush
