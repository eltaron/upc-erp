@extends('layouts.app')

@section('title', 'الجودة QA/QC | UPC ERP')
@section('body')data-scope="erp" data-page="qaqc"@endsection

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
  UPC.app.boot({ title: { ar: 'الجودة QA/QC', en: 'QA/QC' } }).then(() => UPC.app.render(() => OPS.page('qaqc')));
  @endverbatim
</script>
@endpush
