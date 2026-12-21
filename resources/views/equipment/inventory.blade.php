@extends('layouts.app')
@section('title', 'Equipment Inventory')
@section('content')
@php
    $isMaintenanceView = request()->routeIs('maintenance');
@endphp
<header>
    <div><small>ICT MANAGEMENT</small><h1>{{ $isMaintenanceView ? 'Maintenance & Repairs' : 'Equipment Inventory' }}</h1></div>
    <span class="user">👤 {{ auth()->user()->full_name ?? auth()->user()->name }}</span>
</header>
<section class="panel">
    <div class="head">
        <div>
            <h2>{{ $isMaintenanceView ? 'Maintenance & Repairs' : 'All Equipment' }}</h2>
            <p>{{ $isMaintenanceView ? 'Filter equipment requiring maintenance or repair.' : 'Search and manage ICT equipment records.' }}</p>
        </div>
        <div class="actions">
            <details class="file-actions">
                <summary class="btn">⇅ Export</summary>
                <div class="file-actions-menu">
                    <a href="{{ route('equipment.export.excel', request()->only(['q', 'category', 'division', 'equipment_name'])) }}">⬇ Export Excel</a>
                </div>
            </details>
            @unless ($isMaintenanceView)
                <button type="button" class="btn primary" data-modal-url="{{ route('equipment.create') }}" data-modal-title="Add Asset">＋ Add Asset</button>
            @endunless
        </div>
    </div>
    @if ($isMaintenanceView)
        <form class="maintenance-filter" method="GET" action="{{ route('maintenance') }}">
            <label for="maintenance-status">Maintenance status</label>
            <select id="maintenance-status" name="q" aria-label="Maintenance status" onchange="this.form.submit()">
                @foreach (['For Repair', 'Unserviceable', 'For Surrender', 'Surrendered'] as $status)
                    <option value="{{ $status }}" @selected($query === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </form>
    @else
        <form class="inventory-filter-form" method="GET" action="{{ route('equipment.index') }}">
            <label class="inventory-filter-search" for="equipment-search">Search
                <input id="equipment-search" name="q" value="{{ $query }}" placeholder="Search any equipment detail...">
            </label>
            <label for="filter-category">Category
                <select id="filter-category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label for="filter-division">Division
                <select id="filter-division" name="division">
                    <option value="">All divisions</option>
                    @foreach ($divisions as $option)
                        <option value="{{ $option }}" @selected($division === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label for="filter-equipment">Equipment
                <select id="filter-equipment" name="equipment_name">
                    <option value="">All equipment</option>
                    @foreach ($equipmentTypes as $option)
                        <option value="{{ $option }}" @selected($equipmentName === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <div class="inventory-filter-actions">
                <button class="btn" type="submit">Apply filters</button>
                <a class="btn" href="{{ route('equipment.index') }}">Clear</a>
            </div>
        </form>
    @endif
    @if ($latestUpdate && session('undoUpdateId') === $latestUpdate->getKey())
        <form class="undo-update" method="POST" action="{{ route('equipment.undo-latest-update') }}" role="status" aria-label="Latest equipment edit" data-toast data-toast-autohide="false">
            @csrf
            <input type="hidden" name="q" value="{{ $query }}">
            @foreach (request()->only(['category', 'division', 'equipment_name']) as $filter => $value)
                <input type="hidden" name="{{ $filter }}" value="{{ $value }}">
            @endforeach
            <div class="undo-update-message">
                <strong>Latest edit can be undone</strong>
                <span>OS Property No.: {{ $latestUpdate->equipment->property_number ?: '—' }} · PAR No. / ICS No.: {{ $latestUpdate->equipment->property_no }} — {{ $latestUpdate->equipment->equipment_name }}</span>
            </div>
            <button class="btn" type="submit">Undo latest update</button>
        </form>
    @endif
    @if ($isMaintenanceView)
        <div class="table maintenance-table-container">
            <table class="maintenance-table">
                <thead>
                    <tr>
                        <th>OS Property No.</th>
                        <th>PAR No. / ICS No.</th>
                        <th>Equipment</th>
                        <th>Category</th>
                        <th>Date Acquired</th>
                        <th>Status</th>
                        <th>Recommendation</th>
                        <th>Action Taken</th>
                        <th>Accountable Personnel</th>
                        <th>Division / Area</th>
                        <th>Manage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($equipment as $item)
                        <tr>
                            <td><span class="maintenance-cell-label">OS Property No.</span><b>{{ $item->property_number }}</b></td>
                            <td><span class="maintenance-cell-label">PAR No. / ICS No.</span><b>{{ $item->property_no }}</b></td>
                            <td><span class="maintenance-cell-label">Equipment</span>{{ $item->equipment_name }}<small>{{ trim($item->brand.' '.$item->model) }}</small></td>
                            <td><span class="maintenance-cell-label">Category</span>{{ $item->category }}</td>
                            <td><span class="maintenance-cell-label">Date Acquired</span>{{ optional($item->date_acquired)->format('Y-m-d') }}</td>
                            <td><span class="maintenance-cell-label">Status</span><span class="badge">{{ $item->status }}</span></td>
                            <td><span class="maintenance-cell-label">Recommendation</span>{{ $item->recommendation }}</td>
                            <td><span class="maintenance-cell-label">Action Taken</span>{{ $item->action_taken }}</td>
                            <td>
                                <span class="maintenance-cell-label">Accountable Personnel</span>
                                @if ($item->assigned_to)
                                    <a class="personnel-link" href="{{ route('personnel.equipment', ['personnel' => $item->assigned_to]) }}">{{ $item->assigned_to }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td><span class="maintenance-cell-label">Division / Area</span>{{ $item->division }}<small>{{ $item->office }}</small></td>
                            <td><span class="maintenance-cell-label">Manage</span><a href="{{ route('equipment.edit', $item) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td class="maintenance-empty" colspan="11">No equipment matches this maintenance status.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="asset-card-list">
            @forelse ($equipment as $item)
                <article class="asset-card">
                    <header class="asset-card-header">
                        <div class="asset-card-title">
                            <h3>{{ $item->equipment_name }}</h3>
                            <p>{{ trim($item->brand.' '.$item->model) ?: '—' }}</p>
                        </div>
                        <span class="badge">{{ $item->status }}</span>
                    </header>
                    <div class="asset-card-identifiers">
                        <div><small>OS Property No.</small><strong>{{ $item->property_number ?: '—' }}</strong></div>
                        <div><small>PAR No. / ICS No.</small><strong>{{ $item->property_no }}</strong></div>
                    </div>
                    <div class="asset-card-summary">
                        <div><small>Category</small><span>{{ $item->category }}</span></div>
                        <div>
                            <small>Accountable Personnel (MR)</small>
                            @if ($item->assigned_to)
                                <a class="personnel-link" href="{{ route('personnel.equipment', ['personnel' => $item->assigned_to]) }}">{{ $item->assigned_to }}</a>
                            @else
                                <span>—</span>
                            @endif
                        </div>
                        <div><small>Division</small><span>{{ $item->division ?: '—' }}</span></div>
                        <div><small>Area / Location</small><span>{{ $item->office ?: '—' }}</span></div>
                    </div>
                    <div class="asset-card-details">
                        <button
                            class="asset-card-details-trigger"
                            type="button"
                            aria-haspopup="dialog"
                            aria-controls="asset-detail-dialog-{{ $item->id }}"
                            data-asset-details-open
                        >View all asset details</button>
                        <dialog
                            id="asset-detail-dialog-{{ $item->id }}"
                            class="asset-detail-dialog"
                            aria-labelledby="asset-detail-title-{{ $item->id }}"
                        >
                            <div class="asset-detail-dialog-header">
                                <h3 id="asset-detail-title-{{ $item->id }}">Asset details: {{ $item->equipment_name }}</h3>
                                <form method="dialog">
                                    <button class="btn" type="submit">Close</button>
                                </form>
                            </div>
                            <div class="asset-detail-groups">
                                <section class="asset-detail-group">
                                    <h4>Inventory Details</h4>
                                    <dl>
                                        <div><dt>Note</dt><dd>{{ $item->remarks ?: '—' }}</dd></div>
                                        <div><dt>Date Issued to BWC</dt><dd>{{ optional($item->date_issued_to_bwc)->format('Y-m-d') ?: '—' }}</dd></div>
                                        <div><dt>Date Acquired</dt><dd>{{ optional($item->date_acquired)->format('Y-m-d') ?: '—' }}</dd></div>
                                        <div><dt>Brand</dt><dd>{{ $item->brand ?: '—' }}</dd></div>
                                        <div><dt>Model</dt><dd>{{ $item->model ?: '—' }}</dd></div>
                                        <div><dt>Serial No.</dt><dd>{{ $item->serial_no ?: '—' }}</dd></div>
                                        <div><dt>Currently Used By</dt><dd>{{ $item->current_user ?: '—' }}</dd></div>
                                        <div><dt>Added on ICT Inventory</dt><dd>{{ optional($item->created_at)->format('Y-m-d') ?: '—' }}</dd></div>
                                    </dl>
                                </section>
                                <section class="asset-detail-group">
                                    <h4>For Desktop/Laptop</h4>
                                    <dl>
                                        <div><dt>Operating System</dt><dd>{{ $item->operating_system ?: '—' }}</dd></div>
                                        <div><dt>RAM</dt><dd>{{ $item->ram ?: '—' }}</dd></div>
                                        <div><dt>Processor</dt><dd>{{ $item->processor ?: '—' }}</dd></div>
                                        <div><dt>System Type (bit)</dt><dd>{{ $item->system_type ?: '—' }}</dd></div>
                                        <div><dt>Storage Capacity</dt><dd>{{ $item->storage_capacity ?: '—' }}</dd></div>
                                        <div><dt>Wireless LAN MAC Address</dt><dd>{{ $item->wireless_lan_mac_address ?: '—' }}</dd></div>
                                        <div><dt>Anti-virus Installed</dt><dd>{{ is_null($item->antivirus_installed) ? '—' : ($item->antivirus_installed ? 'Yes' : 'No') }}</dd></div>
                                        <div><dt>MS Office Version</dt><dd>{{ $item->ms_office_version ?: '—' }}</dd></div>
                                        <div><dt>MS Office Licensed (Yes / No)</dt><dd>{{ is_null($item->ms_office_licensed) ? '—' : ($item->ms_office_licensed ? 'Yes' : 'No') }}</dd></div>
                                    </dl>
                                </section>
                                <section class="asset-detail-group">
                                    <h4>Printer &amp; Software Maintenance</h4>
                                    <dl>
                                        <div><dt>Printer Ink (Ink Cartridge No.)</dt><dd>{{ $item->ink_cartridge_no ?: '—' }}</dd></div>
                                        <div><dt>Update Software, Inventory, Preventive Maintenance — Done</dt><dd>{{ is_null($item->software_inventory_pm_done) ? '—' : ($item->software_inventory_pm_done ? 'Yes' : 'No') }}</dd></div>
                                        <div><dt>Date</dt><dd>{{ optional($item->software_inventory_pm_date)->format('Y-m-d') ?: '—' }}</dd></div>
                                    </dl>
                                </section>
                                <section class="asset-detail-group">
                                    <h4>Recommendation &amp; Action</h4>
                                    <dl>
                                        <div><dt>Recommendation</dt><dd>{{ $item->recommendation ?: '—' }}</dd></div>
                                        <div><dt>Action</dt><dd>{{ $item->action_taken ?: '—' }}</dd></div>
                                    </dl>
                                </section>
                            </div>
                        </dialog>
                    </div>
                    <div class="asset-card-actions">
                        <a class="btn" href="{{ route('equipment.edit', $item) }}">Edit</a>
                        <form
                            method="POST"
                            action="{{ route('equipment.destroy', $item) }}"
                            data-confirm-title="Delete equipment?"
                            data-confirm-message="Delete this equipment? This action cannot be undone."
                            data-confirm-label="Delete"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn danger">Delete</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="asset-empty">No equipment found.</p>
            @endforelse
        </div>
    @endif
</section>
@unless ($isMaintenanceView)
    <script src="{{ asset('js/asset-details.js') }}" defer></script>
@endunless
@endsection
