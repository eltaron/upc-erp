@extends('layouts.app')

@section('title', 'الوحدات | UPC ERP')
@section('body')data-scope="erp" data-page="units"@endsection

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
  UPC.app.boot({ title: { ar: 'الوحدات', en: 'Units' } }).then(() => UPC.app.render(() => OPS.page('units')));
  @endverbatim
</script>
@endpush
