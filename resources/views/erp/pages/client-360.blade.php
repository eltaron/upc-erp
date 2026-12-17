@extends('layouts.app')

@section('title', 'ملف العميل 360 | UPC ERP')
@section('body')data-scope="erp" data-page="client-360"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'ملف العميل 360', en: 'Client 360' } }).then(() => UPC.app.render(() => POLISH.client360()));
@endverbatim
</script>
@endpush
