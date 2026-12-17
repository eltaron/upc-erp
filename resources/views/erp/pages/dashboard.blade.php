@extends('layouts.app')

@section('title', 'لوحة التحكم | UPC ERP')
@section('body')data-scope="erp" data-page="dashboard" data-title-en="Dashboard | UPC ERP"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-cms.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset_v('assets/js/cms.js') }}"></script>
<script src="{{ asset_v('assets/js/pages/erp-dashboard.js') }}"></script>
@endpush
