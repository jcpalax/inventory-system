@extends('layouts.app')
@section('title', $equipment->exists ? 'Edit Equipment' : 'Add Equipment')
@section('content')
<h1>{{ $equipment->exists ? 'Edit Equipment' : 'Add Equipment' }}</h1>
<section class="panel">
    <form class="grid" method="POST" action="{{ $equipment->exists ? route('equipment.update', $equipment) : route('equipment.store') }}">
        @csrf
        @if ($equipment->exists) @method('PUT') @endif
        @foreach (['property_no'=>'PAR No. / ICS No.','property_number'=>'Property No.','equipment_name'=>'Equipment','brand'=>'Brand','model'=>'Model','serial_no'=>'Serial No.','assigned_to'=>'Accountable Personnel (MR)','division'=>'Division','current_user'=>'Currently Used By','office'=>'Designated Area / Location'] as $field=>$label)
            <label>{{ $label }}@if($field === 'property_no') (optional)@elseif($field === 'equipment_name') * @endif
                <input
                    name="{{ $field }}"
                    value="{{ old($field, $equipment->{$field}) }}"
                    data-uppercase
                    @if($field === 'equipment_name') list="equipment-name-options" placeholder="Select or enter an equipment name" required @endif
                >
                @if($field === 'equipment_name')
                    <small>Select an existing equipment name or type a new one.</small>
                @endif
            </label>
        @endforeach
        <datalist id="equipment-name-options">
            @foreach ($equipmentTypes as $equipmentType)
                <option value="{{ $equipmentType }}"></option>
            @endforeach
        </datalist>
        @php
            $categories = ['Computer Equipment', 'Peripheral Devices', 'Office Equipment', 'Network Equipment'];
            $selectedCategory = old('category', $equipment->category);
        @endphp
        <label>Category *
            <select name="category" required>
                <option value="" disabled @selected(! $selectedCategory)>Select a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                @endforeach
                @if ($selectedCategory && ! in_array($selectedCategory, $categories, true))
                    <option value="{{ $selectedCategory }}" selected>{{ $selectedCategory }}</option>
                @endif
            </select>
        </label>
        <label id="ink-cartridge-field" class="wide" hidden>
            Printer Ink / Ink Cartridge No.
            <input name="ink_cartridge_no" value="{{ old('ink_cartridge_no', $equipment->ink_cartridge_no) }}" maxlength="120" placeholder="Enter the printer ink cartridge number" data-uppercase>
        </label>
        <label>Status
            <select name="status">
                @foreach(['Working','For Repair','Unserviceable','For Surrender','Surrendered'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $equipment->status ?? 'Working') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <label>Date Issued to BWC<input type="date" name="date_issued_to_bwc" value="{{ old('date_issued_to_bwc', optional($equipment->date_issued_to_bwc)->format('Y-m-d')) }}"></label>
        <label>Date Acquired<input type="date" name="date_acquired" value="{{ old('date_acquired', optional($equipment->date_acquired)->format('Y-m-d')) }}"></label>
        <label class="wide">Note<textarea name="remarks" data-uppercase>{{ old('remarks', $equipment->remarks) }}</textarea></label>
        <label>Recommendation<textarea name="recommendation">{{ old('recommendation', $equipment->recommendation) }}</textarea></label>
        <label>Action<textarea name="action_taken">{{ old('action_taken', $equipment->action_taken) }}</textarea></label>
        <h2 class="wide form-section-title">For Desktop/Laptop</h2>
        <label>Operating System<input name="operating_system" value="{{ old('operating_system', $equipment->operating_system) }}"></label>
        <label>RAM<input name="ram" value="{{ old('ram', $equipment->ram) }}" placeholder="e.g. 16 GB"></label>
        <label>Processor<input name="processor" value="{{ old('processor', $equipment->processor) }}"></label>
        <label>System Type (bit)<input name="system_type" value="{{ old('system_type', $equipment->system_type) }}" placeholder="e.g. 64-bit"></label>
        <label>Storage Capacity<input name="storage_capacity" value="{{ old('storage_capacity', $equipment->storage_capacity) }}" placeholder="e.g. 512 GB SSD"></label>
        <label>Wireless LAN MAC Address<input name="wireless_lan_mac_address" value="{{ old('wireless_lan_mac_address', $equipment->wireless_lan_mac_address) }}" maxlength="17"></label>
        @php
            $antivirusInstalled = old('antivirus_installed', $equipment->antivirus_installed);
            $msOfficeLicensed = old('ms_office_licensed', $equipment->ms_office_licensed);
            $softwareInventoryPmDone = old('software_inventory_pm_done', $equipment->software_inventory_pm_done);
        @endphp
        <label>Anti-virus Installed
            <select name="antivirus_installed">
                <option value="" @selected($antivirusInstalled === null || $antivirusInstalled === '')>Not recorded</option>
                <option value="1" @selected($antivirusInstalled === true || $antivirusInstalled === 1 || $antivirusInstalled === '1')>Yes</option>
                <option value="0" @selected($antivirusInstalled === false || $antivirusInstalled === 0 || $antivirusInstalled === '0')>No</option>
            </select>
        </label>
        <label>MS Office Version<input name="ms_office_version" value="{{ old('ms_office_version', $equipment->ms_office_version) }}"></label>
        <label>MS Office Licensed
            <select name="ms_office_licensed">
                <option value="" @selected($msOfficeLicensed === null || $msOfficeLicensed === '')>Not recorded</option>
                <option value="1" @selected($msOfficeLicensed === true || $msOfficeLicensed === 1 || $msOfficeLicensed === '1')>Yes</option>
                <option value="0" @selected($msOfficeLicensed === false || $msOfficeLicensed === 0 || $msOfficeLicensed === '0')>No</option>
            </select>
        </label>
        <h2 class="wide form-section-title">Update Software, Inventory, Preventive Maintenance</h2>
        <label>Done
            <select name="software_inventory_pm_done">
                <option value="" @selected($softwareInventoryPmDone === null || $softwareInventoryPmDone === '')>Not recorded</option>
                <option value="1" @selected($softwareInventoryPmDone === true || $softwareInventoryPmDone === 1 || $softwareInventoryPmDone === '1')>Yes</option>
                <option value="0" @selected($softwareInventoryPmDone === false || $softwareInventoryPmDone === 0 || $softwareInventoryPmDone === '0')>No</option>
            </select>
        </label>
        <label>Date<input type="date" name="software_inventory_pm_date" value="{{ old('software_inventory_pm_date', optional($equipment->software_inventory_pm_date)->format('Y-m-d')) }}"></label>
        <div class="wide"><a class="btn" href="{{ route('equipment.index') }}">Cancel</a><button class="btn primary" type="submit">{{ $equipment->exists ? 'Update' : 'Save Equipment' }}</button></div>
    </form>
</section>
<script src="{{ asset('js/equipment-form.js') }}" defer></script>
@endsection