@extends('layouts.app')

@section('title', 'فريقي اليوم | UPC ERP')
@section('body')data-scope="erp" data-page="my-crew"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-ops.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/workforce.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'فريقي اليوم', en: 'My crew today' } }).then(() => UPC.app.render(() => WF.myCrew()));
@endverbatim
</script>
@endpush
