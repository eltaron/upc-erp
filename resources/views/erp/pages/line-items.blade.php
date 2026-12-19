@extends('layouts.app')

@section('title', 'محرر البنود | UPC ERP')
@section('body')data-scope="erp" data-page="line-items"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'محرر البنود', en: 'Line-item editor' } }).then(() => UPC.app.render(() => POLISH.lineItems()));
@endverbatim
</script>
@endpush
