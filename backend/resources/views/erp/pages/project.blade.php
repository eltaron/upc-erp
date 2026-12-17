@extends('layouts.app')

@section('title', 'مساحة المشروع | UPC ERP')
@section('body')data-scope="erp" data-page="projects"@endsection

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
  UPC.app.boot({ title: { ar: 'مساحة المشروع', en: 'Project workspace' } }).then(() => UPC.app.render(() => OPS.project()));
  @endverbatim
</script>
@endpush
