@extends('layouts.app')
@section('title', 'Import Inventory')
@section('content')
<h1>Import Inventory</h1>
<section class="panel import-panel">
    <h2>Import Excel, Word, CSV, or Google Sheets</h2>
    <p class="muted">Upload a .xlsx, .docx, or .csv file, or enter a Google Sheets link. The first row is treated as headings.</p>
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    @if (session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if (session('stats'))
        <div class="import-stats"><b>{{ session('stats.inserted') }}</b> added · <b>{{ session('stats.updated') }}</b> updated · <b>{{ session('stats.skipped') }}</b> skipped</div>
    @endif
    <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" class="import-form">
        @csrf
        <label>Select File<input type="file" name="import_file" accept=".xlsx,.docx,.csv"></label>
        <div class="muted">—or import directly from Google Sheets—</div>
        <label>Google Sheets Link<input type="url" name="spreadsheet_url" value="{{ old('spreadsheet_url') }}" placeholder="https://docs.google.com/spreadsheets/d/..."></label>
        <p class="muted">The sheet must be shared with “Anyone with the link” as a Viewer or published to the web. For a sheet with multiple tabs, open the inventory tab and include its tab ID (gid) in the link.</p>
        <label class="check"><input type="checkbox" name="update_existing" checked> Update existing records when PAR No. / ICS No. matches</label>
        <button class="btn primary" type="submit">⇧ Import &amp; Automatically Arrange</button>
    </form>
    <div class="import-help">
        <h3>Columns recognized automatically</h3>
        <p>PAR No. / ICS No. (optional) · OS Property No. (optional) · Equipment · Category · Brand · Model · Serial No. · Ink Cartridge No. · Accountable Person · Division · Current User · Designated Area / Location · Status · Date Acquired · Remarks</p>
    </div>
</section>
@endsection