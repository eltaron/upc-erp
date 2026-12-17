@extends('layouts.app')

@section('title', 'العملاء والشركاء | UPC ERP')
@section('body')data-scope="erp" data-page="cms-partners" data-title-en="Clients & partners | UPC ERP"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-cms.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/cms.js') }}"></script>
<script src="{{ asset_v('assets/js/pages/erp-cms-partners.js') }}"></script>
@endpush
