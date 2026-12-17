@extends('layouts.app')

@section('title', 'السلامة HSE | UPC ERP')
@section('body')data-scope="erp" data-page="safety"@endsection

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
  UPC.app.boot({ title: { ar: 'السلامة HSE', en: 'HSE' } }).then(() => UPC.app.render(() => OPS.page('safety')));
  @endverbatim
</script>
@endpush
