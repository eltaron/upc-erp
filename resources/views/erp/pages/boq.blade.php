@extends('layouts.app')

@section('title', 'جدول الكميات BOQ | UPC ERP')
@section('body')data-scope="erp" data-page="boq"@endsection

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
  UPC.app.boot({ title: { ar: 'جدول الكميات BOQ', en: 'Bill of quantities' } }).then(() => UPC.app.render(() => OPS.page('boq')));
  @endverbatim
</script>
@endpush
