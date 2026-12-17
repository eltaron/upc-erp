@extends('layouts.app')

@section('title', 'رسوم تأخير الأقساط | UPC ERP')
@section('body')data-scope="erp" data-page="late-fees"@endsection

@section('content')
  <div id="appContent"></div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/polish.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'رسوم تأخير الأقساط', en: 'Late fees' } }).then(() => UPC.app.render(() => POLISH.lateFees()));
@endverbatim
</script>
@endpush
