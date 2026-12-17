@extends('layouts.app')

@section('title', 'سجل الإنجازات | UPC ERP')
@section('body')data-scope="erp" data-page="cms-records" data-title-en="Track record | UPC ERP"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-cms.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/cms.js') }}"></script>
<script src="{{ asset_v('assets/js/pages/erp-cms-records.js') }}"></script>
@endpush
