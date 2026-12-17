@extends('layouts.app')

@section('title', 'الإشعارات | UPC ERP')
@section('body')data-scope="erp" data-page="notifications" data-title-en="Notifications | UPC ERP"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-cms.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/cms.js') }}"></script>
<script src="{{ asset_v('assets/js/pages/erp-notifications.js') }}"></script>
@endpush
