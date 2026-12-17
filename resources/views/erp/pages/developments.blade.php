@extends('layouts.app')

@section('title', 'المشاريع العقارية | UPC ERP')
@section('body')data-scope="erp" data-page="developments"@endsection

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
  UPC.app.boot({ title: { ar: 'المشاريع العقارية', en: 'Developments' } }).then(() => UPC.app.render(() => OPS.page('developments')));
  @endverbatim
</script>
@endpush
