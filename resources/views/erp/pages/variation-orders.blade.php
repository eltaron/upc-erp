@extends('layouts.app')

@section('title', 'أوامر التغيير | UPC ERP')
@section('body')data-scope="erp" data-page="variation-orders"@endsection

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
  UPC.app.boot({ title: { ar: 'أوامر التغيير', en: 'Variation orders' } }).then(() => UPC.app.render(() => OPS.page('variation-orders')));
  @endverbatim
</script>
@endpush
