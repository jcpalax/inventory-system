@extends('layouts.app')
@section('title', 'Preventive Maintenance Record')
@section('content')
<header>
    <div><small>{{ $definition['label'] }} PREVENTIVE MAINTENANCE</small><h1>Checklist Record</h1></div>
    <span class="user">👤 {{ auth()->user()->full_name ?? auth()->user()->name }}</span>
</header>
<section class="panel pm-record">
    <div class="head pm-page-heading">
        <div>
            <h2>{{ $record->equipment->equipment_name }}</h2>
            <p>Date conducted: {{ $record->date_conducted->format('Y/m/d') }}</p>
        </div>
        <div>
            <a class="btn" href="{{ route('preventive-maintenance.edit', [$type, $record]) }}">Edit</a>
            <form
                method="POST"
                action="{{ route('preventive-maintenance.destroy', [$type, $record]) }}"
                data-confirm-title="Delete checklist?"
                data-confirm-message="Delete this preventive maintenance checklist? This action cannot be undone."
                data-confirm-label="Delete checklist"
                style="display:inline"
            >
                @csrf
                @method('DELETE')
                <button class="btn danger" type="submit">Delete</button>
            </form>
            <a class="btn" href="{{ route('preventive-maintenance.index', $type) }}">Back to records</a>
        </div>
    </div>
    <div class="pm-summary">
        <div><span>Division</span><strong>{{ $record->equipment->division ?: '—' }}</strong></div>
        <div><span>Name of Accountable Officer</span><strong>{{ $record->equipment->assigned_to ?: '—' }}</strong></div>
        <div><span>MR To</span><strong>{{ $record->mr_to ?: '—' }}</strong></div>
        <div><span>Assigned To</span><strong>{{ $record->equipment->current_user ?: '—' }}</strong></div>
        @if ($type === 'laptop')
            <div><span>Position</span><strong>{{ $record->position ?: '—' }}</strong></div>
        @endif
        <div><span>Equipment Type</span><strong>{{ $definition['label'] }}</strong></div>
        <div><span>Brand / Model</span><strong>{{ trim(($record->equipment->brand ?: '').' '.($record->equipment->model ?: '')) ?: '—' }}</strong></div>
        <div><span>Serial No.</span><strong>{{ $record->equipment->serial_no ?: '—' }}</strong></div>
        <div><span>OS Property No.</span><strong>{{ $record->equipment->property_number ?: '—' }}</strong></div>
        <div><span>PAR No. / ICS No.</span><strong>{{ $record->equipment->property_no }}</strong></div>
        <div><span>Date of Acquisition (yyyy/mm/dd)</span><strong>{{ optional($record->equipment->date_acquired)->format('Y/m/d') ?: '—' }}</strong></div>
        <div><span>Equipment Status</span><strong>{{ $record->equipment_status }}</strong></div>
        <div><span>Under Warranty</span><strong>{{ $record->is_under_warranty ? 'Yes' : 'No' }}</strong></div>
        @if ($record->warranty_expiry)
            <div><span>Warranty Expiry</span><strong>{{ $record->warranty_expiry->format('Y/m/d') }}</strong></div>
        @endif
    </div>

    @foreach ($definition['sections'] as $section)
        <h3 class="pm-record-section">{{ $section['title'] }}</h3>
        <div class="table">
            <table>
                <thead>
                    <tr><th>Checklist Item</th><th>Activity</th><th>Performed?</th><th>Condition</th></tr>
                </thead>
                <tbody>
                    @foreach ($section['items'] as $key => $item)
                        <tr>
                            <td>{{ $item['label'] }}</td>
                            <td>{{ $item['instruction'] }}</td>
                            <td>{{ ($record->checklist[$key]['performed'] ?? '') === 'yes' ? 'Yes' : 'No' }}</td>
                            <td>{{ $record->checklist[$key]['condition'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    @if (collect($record->checklist)->contains(fn ($item, $key) => str_starts_with($key, 'custom_')))
        <h3 class="pm-record-section">Additional Checklist Items</h3>
        <div class="table">
            <table>
                <thead>
                    <tr><th>Checklist Item</th><th>Performed?</th><th>Condition</th></tr>
                </thead>
                <tbody>
                    @foreach ($record->checklist as $key => $item)
                        @if (str_starts_with($key, 'custom_'))
                            <tr>
                                <td>{{ $item['label'] ?? '—' }}</td>
                                <td>{{ ($item['performed'] ?? '') === 'yes' ? 'Yes' : 'No' }}</td>
                                <td>{{ $item['condition'] ?? '—' }}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="pm-summary pm-notes">
        <div><span>Diagnosis / Findings</span><strong>{{ $record->diagnosis ?: '—' }}</strong></div>
        <div><span>Action Taken / Recommendation</span><strong>{{ $record->action_recommendation ?: '—' }}</strong></div>
    </div>
</section>
@endsection
