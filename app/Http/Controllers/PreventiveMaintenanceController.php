<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\PreventiveMaintenanceRecord;
use App\Services\SystemActivityNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreventiveMaintenanceController extends Controller
{
    public function __construct(private SystemActivityNotifier $activityNotifier) {}

    public function index(string $type): View
    {
        $definition = $this->typeDefinition($type);
        $records = PreventiveMaintenanceRecord::query()
            ->with('equipment')
            ->where('equipment_type', $type)
            ->latest('date_conducted')
            ->latest()
            ->paginate(20);

        return view('preventive-maintenance.index', [
            'type' => $type,
            'definition' => $definition,
            'records' => $records,
        ]);
    }

    public function create(string $type): View
    {
        return view('preventive-maintenance.create', [
            'type' => $type,
            'definition' => $this->typeDefinition($type),
            'equipment' => Equipment::query()->orderBy('property_no')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse|JsonResponse
    {
        $definition = $this->typeDefinition($type);
        $validated = $request->validate($this->validationRules($definition));
        $validated['checklist'] = $this->mergeCustomChecklistItems(
            $validated['checklist'],
            $request->input('custom_checklist_items', [])
        );
        unset($validated['custom_checklist_items']);

        if (! $validated['is_under_warranty']) {
            $validated['warranty_expiry'] = null;
        }

        $record = PreventiveMaintenanceRecord::create([
            ...$validated,
            'equipment_type' => $type,
        ]);
        $record->load('equipment');
        $equipment = $record->equipment;
        $propertyNumber = $equipment->property_number ?: '—';

        $this->activityNotifier->notifyAll(
            'Preventive maintenance saved',
            "{$definition['label']} checklist for {$equipment->equipment_name} (OS Property No.: {$propertyNumber}; PAR No. / ICS No.: {$equipment->property_no}) was saved by {$request->user()->full_name}.",
            route('preventive-maintenance.show', [$type, $record], false),
        );

        $message = 'Preventive maintenance checklist saved.';
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => route('preventive-maintenance.index', $type),
            ]);
        }

        return redirect()
            ->route('preventive-maintenance.show', [$type, $record])
            ->with('success', $message);
    }

    public function edit(string $type, PreventiveMaintenanceRecord $record): View
    {
        abort_unless($record->equipment_type === $type, 404);
        $record->load('equipment');

        return view('preventive-maintenance.create', [
            'type' => $type,
            'definition' => $this->typeDefinition($type),
            'equipment' => Equipment::query()->orderBy('property_no')->get(),
            'record' => $record,
        ]);
    }

    public function update(Request $request, string $type, PreventiveMaintenanceRecord $record): RedirectResponse|JsonResponse
    {
        abort_unless($record->equipment_type === $type, 404);
        $definition = $this->typeDefinition($type);
        $validated = $request->validate($this->validationRules($definition));
        $validated['checklist'] = $this->mergeCustomChecklistItems(
            $validated['checklist'],
            $request->input('custom_checklist_items', [])
        );
        unset($validated['custom_checklist_items']);

        if (! $validated['is_under_warranty']) {
            $validated['warranty_expiry'] = null;
        }

        $record->update([
            ...$validated,
            'equipment_type' => $type,
        ]);
        $record->load('equipment');
        $equipment = $record->equipment;
        $propertyNumber = $equipment->property_number ?: '—';

        $this->activityNotifier->notifyAll(
            'Preventive maintenance updated',
            "{$definition['label']} checklist for {$equipment->equipment_name} (OS Property No.: {$propertyNumber}; PAR No. / ICS No.: {$equipment->property_no}) was updated by {$request->user()->full_name}.",
            route('preventive-maintenance.show', [$type, $record], false),
        );

        $message = 'Preventive maintenance checklist updated.';
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => route('preventive-maintenance.index', $type),
            ]);
        }

        return redirect()
            ->route('preventive-maintenance.show', [$type, $record])
            ->with('success', $message);
    }

    public function destroy(Request $request, string $type, PreventiveMaintenanceRecord $record): RedirectResponse
    {
        abort_unless($record->equipment_type === $type, 404);
        $definition = $this->typeDefinition($type);
        $record->load('equipment');
        $equipment = $record->equipment;
        $propertyNumber = $equipment->property_number ?: '—';
        $record->delete();

        $this->activityNotifier->notifyAll(
            'Preventive maintenance deleted',
            "{$definition['label']} checklist for {$equipment->equipment_name} (OS Property No.: {$propertyNumber}; PAR No. / ICS No.: {$equipment->property_no}) was deleted by {$request->user()->full_name}.",
            route('preventive-maintenance.index', $type, false),
        );

        return redirect()
            ->route('preventive-maintenance.index', $type)
            ->with('success', 'Preventive maintenance checklist deleted.');
    }

    public function show(string $type, PreventiveMaintenanceRecord $record): View
    {
        abort_unless($record->equipment_type === $type, 404);
        $record->load('equipment');

        return view('preventive-maintenance.show', [
            'type' => $type,
            'definition' => $this->typeDefinition($type),
            'record' => $record,
        ]);
    }

    /**
     * @return array{label: string, sections: array}
     */
    private function typeDefinition(string $type): array
    {
        $definition = config("preventive_maintenance.{$type}");
        abort_unless(is_array($definition), 404);

        return $definition;
    }

    /**
     * @param  array{sections: array}  $definition
     * @return array<string, array<int, mixed>>
     */
    private function validationRules(array $definition): array
    {
        $taskKeys = collect($definition['sections'])
            ->flatMap(fn (array $section): array => array_keys($section['items']))
            ->all();
        $rules = [
            'checklist' => ['required', 'array'],
            'custom_checklist_items' => ['nullable', 'array'],
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'mr_to' => ['nullable', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:150'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'action_recommendation' => ['nullable', 'string', 'max:5000'],
            'equipment_status' => ['required', 'string', 'in:Working,For Repair,Unserviceable,For Surrender,Surrendered'],
            'date_conducted' => ['required', 'date'],
            'is_under_warranty' => ['required', 'boolean'],
            'warranty_expiry' => ['nullable', 'date', 'required_if:is_under_warranty,1'],
        ];
        foreach ($taskKeys as $taskKey) {
            $rules["checklist.{$taskKey}"] = ['required', 'array:performed,condition'];
            $rules["checklist.{$taskKey}.performed"] = ['required', 'in:yes,no'];
            $rules["checklist.{$taskKey}.condition"] = ['nullable', 'string', 'max:500'];
        }
        $rules['custom_checklist_items.*.label'] = ['required', 'string', 'max:150'];
        $rules['custom_checklist_items.*.performed'] = ['required', 'in:yes,no'];
        $rules['custom_checklist_items.*.condition'] = ['nullable', 'string', 'max:500'];

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $checklist
     * @param  array<int, array<string, mixed>>  $customItems
     * @return array<string, mixed>
     */
    private function mergeCustomChecklistItems(array $checklist, array $customItems): array
    {
        foreach (array_values($customItems) as $index => $item) {
            $checklist['custom_'.($index + 1)] = [
                'label' => trim((string) ($item['label'] ?? '')),
                'performed' => (string) ($item['performed'] ?? ''),
                'condition' => trim((string) ($item['condition'] ?? '')),
            ];
        }

        return $checklist;
    }
}
