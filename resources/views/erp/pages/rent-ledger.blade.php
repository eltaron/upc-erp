@extends('layouts.app')

@section('title', 'دفتر الإيجارات | UPC ERP')
@section('body')data-scope="erp" data-page="rent-ledger"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'دفتر الإيجارات', en: 'Rent ledger' } }).then(() => UPC.app.render(() => POLISH.rentLedger()));
@endverbatim
</script>
@endpush
