@extends('layouts.app')

@section('title', 'عملي | UPC ERP')
@section('body')data-scope="erp" data-page="my-work"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-ops.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/offline-queue.js') }}"></script>
<script src="{{ asset_v('assets/js/workforce.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'عملي', en: 'My work' } }).then(() => UPC.app.render(() => WF.myWork()));
@endverbatim
</script>
@endpush
