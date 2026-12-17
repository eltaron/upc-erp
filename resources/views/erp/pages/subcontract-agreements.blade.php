@extends('layouts.app')

@section('title', 'عقود الباطن | UPC ERP')
@section('body')data-scope="erp" data-page="subcontract-agreements"@endsection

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
  UPC.app.boot({ title: { ar: 'عقود الباطن', en: 'Subcontract agreements' } }).then(() => UPC.app.render(() => OPS.page('subcontract-agreements')));
  @endverbatim
</script>
@endpush
