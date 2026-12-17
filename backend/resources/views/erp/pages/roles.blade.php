@extends('layouts.app')

@section('title', 'الأدوار والصلاحيات | UPC ERP')
@section('body')data-scope="erp" data-page="roles"@endsection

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
  UPC.app.boot({ title: { ar: 'الأدوار والصلاحيات', en: 'Roles & permissions' } }).then(() => UPC.app.render(() => OPS.roles()));
  @endverbatim
</script>
@endpush
