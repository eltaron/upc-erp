@extends('layouts.app')

@section('title', 'فرق العمل | UPC ERP')
@section('body')data-scope="erp" data-page="crews"@endsection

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
  UPC.app.boot({ title: { ar: 'فرق العمل', en: 'Crews' } }).then(() => UPC.app.render(() => OPS.page('crews')));
@endverbatim
</script>
@endpush
