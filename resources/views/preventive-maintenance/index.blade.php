@extends('layouts.app')
@section('title', 'Preventive Maintenance - '.$definition['label'])
@section('content')
<header>
    <div><small>ICT MANAGEMENT</small><h1>{{ $definition['label'] }} Preventive Maintenance</h1></div>
    <span class="user">👤 {{ auth()->user()->full_name ?? auth()->user()->name }}</span>
</header>
<section class="panel">
    <div class="head">
        <div>
            <h2>Maintenance Checklists</h2>
            <p>Saved preventive maintenance records for {{ strtolower($definition['label']) }} equipment.</p>
        </div>
        <button type="button" class="btn primary" data-modal-url="{{ route('preventive-maintenance.create', $type) }}" data-modal-title="New {{ $definition['label'] }} Checklist">＋ New Checklist</button>
    </div>
    <div class="table">
        <table>
            <thead>
                <tr>
                    <th>Date Conducted</th>
                    <th>OS Property No.</th>
                    <th>PAR No. / ICS No.</th>
                    <th>Equipment</th>
                    <th>Division</th>
                    <th>Name of Accountable Officer</th>
                    <th>Equipment Status</th>
                    <th>Warranty</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td>{{ $record->date_conducted->format('Y/m/d') }}</td>
                        <td><b>{{ $record->equipment->property_number ?: '—' }}</b></td>
                        <td><b>{{ $record->equipment->property_no }}</b></td>
                        <td>{{ $record->equipment->equipment_name }}</td>
                        <td>{{ $record->equipment->division ?: '—' }}</td>
                        <td>{{ $record->equipment->assigned_to ?: '—' }}</td>
                        <td><span class="badge">{{ $record->equipment_status }}</span></td>
                        <td>
                            {{ $record->is_under_warranty ? 'Yes' : 'No' }}
                            @if ($record->warranty_expiry)
                                <small>Expires {{ $record->warranty_expiry->format('Y/m/d') }}</small>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('preventive-maintenance.show', [$type, $record]) }}">View</a>
                            <a href="{{ route('preventive-maintenance.edit', [$type, $record]) }}">Edit</a>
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
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">No preventive maintenance records saved for this equipment type.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</section>
@endsection
