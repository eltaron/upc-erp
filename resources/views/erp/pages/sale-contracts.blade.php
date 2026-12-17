@extends('layouts.app')

@section('title', 'عقود البيع | UPC ERP')
@section('body')data-scope="erp" data-page="sale-contracts"@endsection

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
  UPC.app.boot({ title: { ar: 'عقود البيع', en: 'Sale contracts' } }).then(() => UPC.app.render(() => OPS.page('sale-contracts')));
  @endverbatim
</script>
@endpush
