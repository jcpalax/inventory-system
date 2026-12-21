@extends('layouts.app')
@section('title', 'Personnel Equipment')
@section('body-class', 'accountability-print')
@section('content')
<header>
    <div>
        <small>ACCOUNTABILITY (MR)</small>
        <h1>{{ $personnel }}</h1>
    </div>
    <div class="actions no-print">
        <button class="btn" type="button" data-print-page>Print</button>
        <a class="btn" href="{{ route('equipment.index') }}">Back to Equipment Inventory</a>
    </div>
</header>
<section class="panel">
    <div class="head">
        <div>
            <h2>Equipment Under Accountability</h2>
            <p>ICT equipment assigned to {{ $personnel }} and its current location and user.</p>
        </div>
        <div class="stat"><span>Total Equipment</span><b>{{ $equipment->count() }}</b></div>
    </div>
    <div class="table">
        <table>
            <thead>
                <tr>
                    <th>OS Property No.</th>
                    <th>PAR No. / ICS No.</th>
                    <th>Equipment</th>
                    <th>Category</th>
                    <th>Division</th>
                    <th>Designated Area / Location</th>
                    <th>Currently Used By</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($equipment as $item)
                    <tr>
                        <td><b>{{ $item->property_number ?: '—' }}</b></td>
                        <td><b>{{ $item->property_no }}</b></td>
                        <td>{{ $item->equipment_name }}<small>{{ trim($item->brand.' '.$item->model) }}</small></td>
                        <td>{{ $item->category }}</td>
                        <td>{{ $item->division ?: 'Not specified' }}</td>
                        <td>{{ $item->office ?: 'Not specified' }}</td>
                        <td>{{ $item->current_user ?: 'Not specified' }}</td>
                        <td><span class="badge">{{ $item->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8">No equipment is currently recorded under this person's accountability.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<script src="{{ asset('js/personnel-equipment.js') }}" defer></script>
@endsection
