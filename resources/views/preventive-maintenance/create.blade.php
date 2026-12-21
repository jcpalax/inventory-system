@extends('layouts.app')
@section('title', isset($record) ? 'Edit '.$definition['label'].' Checklist' : 'New '.$definition['label'].' Checklist')
@section('content')
<header>
    <div><small>PREVENTIVE MAINTENANCE</small><h1>{{ isset($record) ? 'Edit' : 'New' }} {{ $definition['label'] }} Checklist</h1></div>
    <span class="user">👤 {{ auth()->user()->full_name ?? auth()->user()->name }}</span>
</header>
<section class="panel">
    <div class="head pm-page-heading">
        <div>
            <h2>Preventive Maintenance Checklist</h2>
            <p>{{ isset($record) ? 'Update the inventory asset and inspection results.' : 'Choose an inventory asset and record each inspection result.' }}</p>
        </div>
        <a class="btn" href="{{ route('preventive-maintenance.index', $type) }}">Back to records</a>
    </div>
    @if ($equipment->isEmpty())
        <div class="pm-empty">
            <p>No equipment is available to link to this checklist.</p>
            <a class="btn" href="{{ route('equipment.create') }}">Add equipment to inventory</a>
        </div>
    @else
        <form class="pm-form" method="POST" action="{{ isset($record) ? route('preventive-maintenance.update', [$type, $record]) : route('preventive-maintenance.store', $type) }}">
            @csrf
            @if (isset($record))
                @method('PUT')
            @endif
            <fieldset class="pm-section">
                <legend>Equipment and Conducted By</legend>
                <label class="pm-full">Existing Inventory Equipment *
                    <select name="equipment_id" required>
                        <option value="">Select equipment</option>
                        @foreach ($equipment as $item)
                            <option
                                value="{{ $item->id }}"
                                data-brand="{{ $item->brand }}"
                                data-model="{{ $item->model }}"
                                data-serial="{{ $item->serial_no }}"
                                data-property-number="{{ $item->property_number }}"
                                data-par-ics-number="{{ $item->property_no }}"
                                data-date-acquired="{{ optional($item->date_acquired)->format('Y/m/d') }}"
                                data-division="{{ $item->division }}"
                                data-accountable-officer="{{ $item->assigned_to }}"
                                data-assigned-to="{{ $item->current_user }}"
                                @selected((string) old('equipment_id', $record->equipment_id ?? null) === (string) $item->id)
                            >
                                OS Property No.: {{ $item->property_number ?: '—' }} · PAR No. / ICS No.: {{ $item->property_no }} — {{ $item->equipment_name }}{{ $item->brand ? ' · '.$item->brand : '' }}{{ $item->model ? ' '.$item->model : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('equipment_id')<small class="pm-error">{{ $message }}</small>@enderror
                    <small>Division, accountable officer, equipment details and acquisition date are shown from the linked inventory record.</small>
                </label>
                <div class="pm-summary pm-equipment-preview" data-equipment-preview hidden>
                    <div><span>Division</span><strong data-equipment-field="division"></strong></div>
                    <div><span>Name of Accountable Officer</span><strong data-equipment-field="accountableOfficer"></strong></div>
                    <div><span>Assigned To</span><strong data-equipment-field="assignedTo"></strong></div>
                    <div><span>Equipment Type</span><strong>{{ $definition['label'] }}</strong></div>
                    <div><span>Brand / Model</span><strong data-equipment-field="brandModel"></strong></div>
                    <div><span>Serial No.</span><strong data-equipment-field="serial"></strong></div>
                    <div><span>OS Property No.</span><strong data-equipment-field="propertyNumber"></strong></div>
                    <div><span>PAR No. / ICS No.</span><strong data-equipment-field="parIcsNumber"></strong></div>
                    <div><span>Date of Acquisition (yyyy/mm/dd)</span><strong data-equipment-field="dateAcquired"></strong></div>
                </div>
                @if ($type === 'laptop')
                    <label>Position
                        <input name="position" value="{{ old('position', $record->position ?? '') }}" maxlength="150">
                    </label>
                @endif
                <label>MR To
                    <input name="mr_to" value="{{ old('mr_to', $record->mr_to ?? '') }}" maxlength="150">
                </label>
                <label>Date Conducted (yyyy/mm/dd) *
                    <input type="date" name="date_conducted" value="{{ old('date_conducted', optional($record->date_conducted ?? null)->format('Y-m-d') ?: now()->format('Y-m-d')) }}" required>
                    @error('date_conducted')<small class="pm-error">{{ $message }}</small>@enderror
                </label>
            </fieldset>

            @foreach ($definition['sections'] as $section)
                <fieldset class="pm-section">
                    <legend>{{ $section['title'] }}</legend>
                    <div class="pm-task-list">
                        @foreach ($section['items'] as $key => $item)
                            <div class="pm-task">
                                <div class="pm-task-description">
                                    <strong>{{ $item['label'] }}</strong>
                                    <span>{{ $item['instruction'] }}</span>
                                </div>
                                <label>Performed? *
                                    <select name="checklist[{{ $key }}][performed]" required>
                                        <option value="">Select</option>
                                        <option value="yes" @selected(old("checklist.{$key}.performed", $record->checklist[$key]['performed'] ?? '') === 'yes')>Yes</option>
                                        <option value="no" @selected(old("checklist.{$key}.performed", $record->checklist[$key]['performed'] ?? '') === 'no')>No</option>
                                    </select>
                                    @error("checklist.{$key}.performed")<small class="pm-error">{{ $message }}</small>@enderror
                                </label>
                                <label>Condition
                                    <input name="checklist[{{ $key }}][condition]" value="{{ old("checklist.{$key}.condition", $record->checklist[$key]['condition'] ?? '') }}" maxlength="500" placeholder="Enter observed condition">
                                    @error("checklist.{$key}.condition")<small class="pm-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <fieldset class="pm-section">
                <legend>Additional Checklist Items</legend>
                <p>Add optional checklist items, then mark whether each item was performed and describe its condition.</p>
                <div class="pm-task-list" data-custom-checklist-list>
                    @php
                        $customItems = old('custom_checklist_items');
                        if (! is_array($customItems) && isset($record)) {
                            $customItems = collect($record->checklist)
                                ->filter(fn (array $item, string $key): bool => str_starts_with($key, 'custom_'))
                                ->values()
                                ->all();
                        }
                        $customItems = is_array($customItems) ? $customItems : [];
                    @endphp
                    @foreach ($customItems as $index => $customItem)
                        <div class="pm-task" data-custom-checklist-item>
                            <label>Checklist Item *
                                <input name="custom_checklist_items[{{ $index }}][label]" value="{{ $customItem['label'] ?? '' }}" maxlength="150" required>
                            </label>
                            <label>Performed? *
                                <select name="custom_checklist_items[{{ $index }}][performed]" required>
                                    <option value="">Select</option>
                                    <option value="yes" @selected(($customItem['performed'] ?? '') === 'yes')>Yes</option>
                                    <option value="no" @selected(($customItem['performed'] ?? '') === 'no')>No</option>
                                </select>
                            </label>
                            <label>Condition
                                <input name="custom_checklist_items[{{ $index }}][condition]" value="{{ $customItem['condition'] ?? '' }}" maxlength="500" placeholder="Enter observed condition">
                            </label>
                            <button class="btn danger" type="button" data-remove-custom-checklist-item>Remove item</button>
                        </div>
                    @endforeach
                </div>
                <template data-custom-checklist-template>
                    <div class="pm-task" data-custom-checklist-item>
                        <label>Checklist Item *
                            <input name="custom_checklist_items[__INDEX__][label]" maxlength="150" required>
                        </label>
                        <label>Performed? *
                            <select name="custom_checklist_items[__INDEX__][performed]" required>
                                <option value="">Select</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </label>
                        <label>Condition
                            <input name="custom_checklist_items[__INDEX__][condition]" maxlength="500" placeholder="Enter observed condition">
                        </label>
                        <button class="btn danger" type="button" data-remove-custom-checklist-item>Remove item</button>
                    </div>
                </template>
                <button class="btn" type="button" data-add-custom-checklist-item>＋ Add checklist item</button>
            </fieldset>

            <fieldset class="pm-section">
                <legend>Warranty</legend>
                <div class="pm-form-grid">
                    <label>Is the equipment under warranty? *
                        <select name="is_under_warranty" required>
                            <option value="">Select</option>
                            <option value="1" @selected(old('is_under_warranty', isset($record) ? ($record->is_under_warranty ? '1' : '0') : '') === '1')>Yes</option>
                            <option value="0" @selected(old('is_under_warranty', isset($record) ? ($record->is_under_warranty ? '1' : '0') : '') === '0')>No</option>
                        </select>
                    </label>
                    <label>Warranty expiry date (yyyy/mm/dd)
                        <input type="date" name="warranty_expiry" value="{{ old('warranty_expiry', optional($record->warranty_expiry ?? null)->format('Y-m-d')) }}">
                    </label>
                </div>
            </fieldset>
            @error('warranty_expiry')<p class="pm-error">{{ $message }}</p>@enderror

            <fieldset class="pm-section">
                <legend>Findings and Status</legend>
                <div class="pm-form-grid">
                    <label>Diagnosis / Findings
                        <textarea name="diagnosis" rows="4" maxlength="5000">{{ old('diagnosis', $record->diagnosis ?? '') }}</textarea>
                    </label>
                    <label>Action Taken / Recommendation
                        <textarea name="action_recommendation" rows="4" maxlength="5000">{{ old('action_recommendation', $record->action_recommendation ?? '') }}</textarea>
                    </label>
                    <label>Equipment Status *
                        <select name="equipment_status" required>
                            <option value="">Select status</option>
                            @foreach (['Working', 'For Repair', 'Unserviceable', 'For Surrender', 'Surrendered'] as $status)
                                <option value="{{ $status }}" @selected(old('equipment_status', $record->equipment_status ?? '') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('equipment_status')<small class="pm-error">{{ $message }}</small>@enderror
                    </label>
                </div>
            </fieldset>
            <div class="pm-actions">
                <a class="btn" href="{{ route('preventive-maintenance.index', $type) }}">Cancel</a>
                <button class="btn primary" type="submit">{{ isset($record) ? 'Update Checklist' : 'Save Checklist' }}</button>
            </div>
        </form>
    @endif
</section>
@endsection
