@extends('layouts.app')

@section('title', 'الخدمات | UPC ERP')
@section('body')data-scope="erp" data-page="cms-services" data-title-en="Services | UPC ERP"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-cms.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/cms.js') }}"></script>
<script src="{{ asset_v('assets/js/pages/erp-cms-services.js') }}"></script>
@endpush
