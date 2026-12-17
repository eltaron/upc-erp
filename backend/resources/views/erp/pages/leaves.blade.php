@extends('layouts.app')

@section('title', 'الإجازات | UPC ERP')
@section('body')data-scope="erp" data-page="leaves"@endsection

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
  UPC.app.boot({ title: { ar: 'الإجازات', en: 'Leave requests' } }).then(() => UPC.app.render(() => OPS.page('leaves')));
  @endverbatim
</script>
@endpush
