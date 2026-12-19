@extends('layouts.app')

@section('title', 'المستخلصات | UPC ERP')
@section('body')data-scope="erp" data-page="progress-certificates"@endsection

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
  UPC.app.boot({ title: { ar: 'المستخلصات', en: 'Progress certificates' } }).then(() => UPC.app.render(() => OPS.page('progress-certificates')));
  @endverbatim
</script>
@endpush
