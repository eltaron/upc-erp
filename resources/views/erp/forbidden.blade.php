@extends('layouts.app')

@section('title', tr('غير مصرح', 'Forbidden').' | UPC ERP')
@section('body')data-scope="erp" data-page="{{ $module }}"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
  {{-- app.js renders the shell and the "no access" panel for modules the role cannot open --}}
  <script>UPC.app.boot({ title: { ar: 'غير مصرح', en: 'Forbidden' } });</script>
@endpush
