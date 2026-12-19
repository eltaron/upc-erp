@extends('layouts.app')

@section('title', 'قسيمة راتب | UPC ERP')
@section('body')data-scope="erp" data-page="payslip"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'قسيمة راتب', en: 'Payslip' } }).then(() => UPC.app.render(() => POLISH.payslip()));
@endverbatim
</script>
@endpush
