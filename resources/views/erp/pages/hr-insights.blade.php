@extends('layouts.app')

@section('title', 'تحليلات الموارد البشرية | UPC ERP')
@section('body')data-scope="erp" data-page="hr-insights"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'تحليلات الموارد البشرية', en: 'HR insights' } }).then(() => UPC.app.render(() => POLISH.hrInsights()));
@endverbatim
</script>
@endpush
