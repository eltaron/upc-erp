@extends('layouts.app')

@section('title', 'مدفوعات الموردين | UPC ERP')
@section('body')data-scope="erp" data-page="supplier-payments"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'مدفوعات الموردين', en: 'Supplier payments' } }).then(() => UPC.app.render(() => POLISH.supplierPayments()));
@endverbatim
</script>
@endpush
