@extends('layouts.app')

@section('title', 'لوحة القوى العاملة | UPC ERP')
@section('body')data-scope="erp" data-page="workforce"@endsection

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
  UPC.app.boot({ title: { ar: 'لوحة القوى العاملة', en: 'Workforce dashboard' } }).then(() => UPC.app.render(() => WF.dashboard()));
@endverbatim
</script>
@endpush
