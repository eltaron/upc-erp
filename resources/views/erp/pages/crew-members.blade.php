@extends('layouts.app')

@section('title', 'أعضاء الفرق | UPC ERP')
@section('body')data-scope="erp" data-page="crew-members"@endsection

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
  UPC.app.boot({ title: { ar: 'أعضاء الفرق', en: 'Crew members' } }).then(() => UPC.app.render(() => OPS.page('crew-members')));
@endverbatim
</script>
@endpush
