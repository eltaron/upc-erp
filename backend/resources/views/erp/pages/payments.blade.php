@extends('layouts.app')

@section('title', 'المقبوضات | UPC ERP')
@section('body')data-scope="erp" data-page="payments"@endsection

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
  UPC.app.boot({ title: { ar: 'المقبوضات', en: 'Payments' } }).then(() => UPC.app.render(() => OPS.page('payments')));
  @endverbatim
</script>
@endpush
