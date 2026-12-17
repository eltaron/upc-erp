@extends('layouts.app')

@section('title', 'رسائل الموقع | UPC ERP')
@section('body')data-scope="erp" data-page="inquiries" data-title-en="Website inquiries | UPC ERP"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-cms.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/cms.js') }}"></script>
<script src="{{ asset_v('assets/js/pages/erp-inquiries.js') }}"></script>
@endpush
