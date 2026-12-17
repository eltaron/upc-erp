@extends('layouts.app')

@section('title', 'أوامر الشراء | UPC ERP')
@section('body')data-scope="erp" data-page="purchase-orders"@endsection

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
  UPC.app.boot({ title: { ar: 'أوامر الشراء', en: 'Purchase orders' } }).then(() => UPC.app.render(() => OPS.page('purchase-orders')));
  @endverbatim
</script>
@endpush
