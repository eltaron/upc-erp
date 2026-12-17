@extends('layouts.app')

@section('title', 'المعدات والمركبات | UPC ERP')
@section('body')data-scope="erp" data-page="fleet"@endsection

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
  UPC.app.boot({ title: { ar: 'المعدات والمركبات', en: 'Fleet & equipment' } }).then(() => UPC.app.render(() => OPS.page('fleet')));
  @endverbatim
</script>
@endpush
