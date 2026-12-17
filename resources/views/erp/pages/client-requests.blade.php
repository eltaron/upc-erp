@extends('layouts.app')

@section('title', 'طلبات العملاء | UPC ERP')
@section('body')data-scope="erp" data-page="client-requests"@endsection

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
  UPC.app.boot({ title: { ar: 'طلبات العملاء', en: 'Client requests' } }).then(() => UPC.app.render(() => OPS.clientRequests()));
  @endverbatim
</script>
@endpush
