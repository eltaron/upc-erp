@extends('layouts.app')

@section('title', 'عهد الأدوات وPPE | UPC ERP')
@section('body')data-scope="erp" data-page="custody"@endsection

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
  UPC.app.boot({ title: { ar: 'عهد الأدوات وPPE', en: 'Tool & PPE custody' } }).then(() => UPC.app.render(() => OPS.page('custody')));
@endverbatim
</script>
@endpush
