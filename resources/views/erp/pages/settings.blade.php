@extends('layouts.app')

@section('title', 'إعدادات النظام | UPC ERP')
@section('body')data-scope="erp" data-page="settings"@endsection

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
  UPC.app.boot({ title: { ar: 'إعدادات النظام', en: 'System settings' } }).then(() => UPC.app.render(() => OPS.settings()));
  @endverbatim
</script>
@endpush
