@extends('layouts.app')

@section('title', 'سجل النشاط | UPC ERP')
@section('body')data-scope="erp" data-page="audit"@endsection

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
  UPC.app.boot({ title: { ar: 'سجل النشاط', en: 'Activity log' } }).then(() => UPC.app.render(() => OPS.page('audit')));
  @endverbatim
</script>
@endpush
