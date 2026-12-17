@extends('layouts.app')

@section('title', 'العمولات | UPC ERP')
@section('body')data-scope="erp" data-page="commissions"@endsection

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
  UPC.app.boot({ title: { ar: 'العمولات', en: 'Commissions' } }).then(() => UPC.app.render(() => OPS.page('commissions')));
  @endverbatim
</script>
@endpush
