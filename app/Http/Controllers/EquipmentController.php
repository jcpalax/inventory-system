<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentUpdateHistory;
use App\Services\SystemActivityNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

class EquipmentController extends Controller
{
    private const EQUIPMENT_TYPES_WITHOUT_PROPERTY_NUMBER_WARNING = [
        'UPS',
        'Monitor',
        'Keyboard',
        'Mouse',
        'Webcam',
        'Headphones',
        'Wi-Fi Dongle',
    ];

    public function __construct(private SystemActivityNotifier $activityNotifier) {}

    public function dashboard(): View
    {
        $statusCounts = Equipment::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $statusClasses = [
            'Working' => 'overview-working',
            'For Repair' => 'overview-repair',
            'Unserviceable' => 'overview-unserviceable',
            'For Surrender' => 'overview-for-surrender',
            'Surrendered' => 'overview-surrendered',
        ];
        foreach ($statusCounts->keys()->diff(array_keys($statusClasses)) as $status) {
            $statusClasses[$status] = 'overview-other';
        }
        $total = (int) $statusCounts->sum();
        $statusOverview = collect($statusClasses)
            ->map(fn (string $class, string $status): array => [
                'label' => $status,
                'count' => (int) $statusCounts->get($status, 0),
                'percentage' => $total > 0
                    ? round(((int) $statusCounts->get($status, 0) / $total) * 100, 1)
                    : 0,
                'class' => $class,
            ]);

        return view('equipment.index', [
            'total' => $total,
            'statusOverview' => $statusOverview,
        ]);
    }

    public function inventory(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $division = trim((string) $request->query('division', ''));
        $equipmentName = trim((string) $request->query('equipment_name', ''));
        $equipment = $this->filteredInventory($request)->get();

        return view('equipment.inventory', [
            'equipment' => $equipment,
            'query' => $query,
            'category' => $category,
            'division' => $division,
            'equipmentName' => $equipmentName,
            'categories' => Equipment::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'divisions' => Equipment::query()
                ->whereNotNull('division')
                ->where('division', '!=', '')
                ->distinct()
                ->orderBy('division')
                ->pluck('division'),
            'equipmentTypes' => $this->equipmentNameOptions(),
            'latestUpdate' => EquipmentUpdateHistory::query()
                ->with('equipment')
                ->whereNull('undone_at')
                ->whereNotNull('equipment_id')
                ->orderByDesc('id')
                ->first(),
        ]);
    }

    public function maintenance(Request $request): View
    {
        $allowedStatuses = ['For Repair', 'Unserviceable', 'For Surrender', 'Surrendered'];
        $query = trim((string) $request->query('q', 'For Repair'));
        if (! in_array($query, $allowedStatuses, true)) {
            $query = 'For Repair';
        }

        $equipment = Equipment::query()
            ->where('status', $query)
            ->latest()
            ->get();

        return view('equipment.inventory', [
            'equipment' => $equipment,
            'query' => $query,
            'latestUpdate' => EquipmentUpdateHistory::query()
                ->with('equipment')
                ->whereNull('undone_at')
                ->whereNotNull('equipment_id')
                ->orderByDesc('id')
                ->first(),
        ]);
    }

    public function undoLatestUpdate(Request $request): RedirectResponse
    {
        $queryParameters = $request->only(['q', 'category', 'division', 'equipment_name']);
        $equipment = DB::transaction(function (): ?Equipment {
            $history = EquipmentUpdateHistory::query()
                ->whereNull('undone_at')
                ->whereNotNull('equipment_id')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $history) {
                return null;
            }

            $equipment = Equipment::query()
                ->lockForUpdate()
                ->find($history->equipment_id);

            if (! $equipment) {
                return null;
            }

            $equipment->fill($history->previous_data);
            $equipment->save();
            $history->update(['undone_at' => now()]);

            return $equipment;
        });

        if (! $equipment) {
            return redirect()
                ->route('equipment.index', $queryParameters)
                ->withErrors('There is no equipment update available to undo.');
        }

        $propertyNumber = $equipment->property_number ?: '—';
        $this->activityNotifier->notifyAll(
            'Equipment update undone',
            "{$equipment->equipment_name} (PAR No. / ICS No.: {$equipment->property_no}; OS Property No.: {$propertyNumber}) was restored by {$request->user()->full_name}.",
            route('equipment.index', [], false),
        );

        return redirect()
            ->route('equipment.index', $queryParameters)
            ->with('success', "Latest update to PAR No. / ICS No. {$equipment->property_no} was undone.");
    }

    public function exportExcel(Request $request): Response
    {
        $equipment = $this->filteredInventory($request)->get();
        $content = $this->createXlsx($equipment);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="equipment-inventory.xlsx"',
        ]);
    }

    public function exportWord(Request $request): Response
    {
        $equipment = $this->filteredInventory($request)->get();
        $content = $this->createDocx($equipment);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="equipment-inventory.docx"',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $equipment = $this->filteredInventory($request)->get();

        return response($this->createPdf($equipment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="equipment-inventory.pdf"',
        ]);
    }

    public function personnelEquipment(string $personnel): View
    {
        $equipment = Equipment::query()
            ->where('assigned_to', $personnel)
            ->orderBy('property_no')
            ->get();

        return view('personnel.equipment', [
            'personnel' => $personnel,
            'equipment' => $equipment,
        ]);
    }

    public function create(): View
    {
        return view('equipment.form', [
            'equipment' => new Equipment,
            'equipmentTypes' => $this->equipmentFormOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->has('items')) {
            return $this->storeBatch($request);
        }

        try {
            $equipment = Equipment::create($this->validated($request));
        } catch (UniqueConstraintViolationException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unable to save equipment because the PAR No. / ICS No. conflicts with a database constraint.',
                    'errors' => [
                        'property_no' => ['Please verify the PAR No. / ICS No. and try again.'],
                    ],
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors([
                    'property_no' => 'Unable to save equipment because the PAR No. / ICS No. conflicts with a database constraint. Please verify the number and try again.',
                ]);
        }

        $propertyNumber = $equipment->property_number ?: '—';

        $this->activityNotifier->notifyAll(
            'New equipment added',
            "{$equipment->equipment_name} (PAR No. / ICS No.: {$equipment->property_no}; OS Property No.: {$propertyNumber}) was added by {$request->user()->full_name}.",
            route('equipment.index', [], false),
        );

        $hasMatchingPropertyNumber = $this->hasMatchingPropertyNumber(
            $equipment->property_number,
            [$equipment->id],
            $equipment->equipment_name
        );
        $redirect = $hasMatchingPropertyNumber
            ? redirect()->route('equipment.edit', $equipment)
            : redirect()->route('equipment.index');
        $redirect->with('success', 'Equipment added successfully.');
        if ($hasMatchingPropertyNumber) {
            $redirect->with('warning', $this->propertyNumberWarning());
        }

        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Equipment added successfully.');

            return response()->json([
                'success' => true,
                'message' => 'Equipment added successfully.',
                'redirect' => route('equipment.index'),
            ]);
        }

        return $redirect;
    }

    private function storeBatch(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validatedBatch($request);

        try {
            $equipmentItems = DB::transaction(function () use ($validated): array {
                $commonData = $validated;
                unset(
                    $commonData['items'],
                    $commonData['property_number_mode'],
                    $commonData['shared_property_number'],
                );

                $equipmentItems = [];
                foreach ($validated['items'] as $item) {
                    $propertyNumber = $validated['property_number_mode'] === 'same'
                        ? ($validated['shared_property_number'] ?? null)
                        : ($item['property_number'] ?? null);
                    unset($item['property_number']);

                    $equipmentItems[] = Equipment::create(array_merge(
                        $commonData,
                        $item,
                        ['property_number' => $propertyNumber],
                    ));
                }

                return $equipmentItems;
            });
        } catch (UniqueConstraintViolationException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unable to save equipment because the PAR No. / ICS No. conflicts with a database constraint.',
                    'errors' => [
                        'property_no' => ['Please verify the PAR No. / ICS No. and try again.'],
                    ],
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors([
                    'property_no' => 'Unable to save equipment because the PAR No. / ICS No. conflicts with a database constraint. Please verify the number and try again.',
                ]);
        }

        foreach ($equipmentItems as $equipment) {
            $propertyNumber = $equipment->property_number ?: '—';
            $this->activityNotifier->notifyAll(
                'New equipment added',
                "{$equipment->equipment_name} (PAR No. / ICS No.: {$equipment->property_no}; OS Property No.: {$propertyNumber}) was added by {$request->user()->full_name}.",
                route('equipment.index', [], false),
            );
        }

        $hasMatchingPropertyNumber = false;
        $equipmentIds = array_map(
            fn (Equipment $equipment): int => (int) $equipment->getKey(),
            $equipmentItems
        );
        foreach ($equipmentItems as $equipment) {
            if ($this->hasMatchingPropertyNumber(
                $equipment->property_number,
                $equipmentIds,
                $equipment->equipment_name
            )) {
                $hasMatchingPropertyNumber = true;
                break;
            }
        }

        $successMessage = count($equipmentItems) === 1
            ? 'Equipment added successfully.'
            : count($equipmentItems).' equipment items added successfully.';
        $redirect = redirect()
            ->route('equipment.index')
            ->with('success', $successMessage);
        if ($hasMatchingPropertyNumber) {
            $redirect->with('warning', $this->propertyNumberWarning());
        }

        if ($request->expectsJson()) {
            $request->session()->flash('success', $successMessage);

            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'redirect' => route('equipment.index'),
            ]);
        }

        return $redirect;
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipment.form', [
            'equipment' => $equipment,
            'equipmentTypes' => $this->equipmentFormOptions(),
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $validated = $this->validated($request);
        try {
            $updateHistory = DB::transaction(function () use ($equipment, $validated): EquipmentUpdateHistory {
                $lockedEquipment = Equipment::query()
                    ->lockForUpdate()
                    ->findOrFail($equipment->id);
                $updateHistory = $lockedEquipment->recordUpdateHistory();
                $lockedEquipment->update($validated);

                return $updateHistory;
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors([
                    'property_no' => 'Unable to save equipment because the PAR No. / ICS No. conflicts with a database constraint. Please verify the number and try again.',
                ]);
        }

        $equipment->refresh();
        $propertyNumber = $equipment->property_number ?: '—';
        $this->activityNotifier->notifyAll(
            'Equipment updated',
            "{$equipment->equipment_name} (PAR No. / ICS No.: {$equipment->property_no}; OS Property No.: {$propertyNumber}) was updated by {$request->user()->full_name}.",
            route('equipment.index', [], false),
        );

        $hasMatchingPropertyNumber = $this->hasMatchingPropertyNumber(
            $equipment->property_number,
            [$equipment->id],
            $equipment->equipment_name
        );
        $redirect = $hasMatchingPropertyNumber
            ? redirect()->route('equipment.edit', $equipment)
            : redirect()->route('equipment.index');
        $redirect
            ->with('success', 'Equipment updated successfully.')
            ->with('undoUpdateId', $updateHistory->getKey());
        if ($hasMatchingPropertyNumber) {
            $redirect->with('warning', $this->propertyNumberWarning());
        }

        return $redirect;
    }

    public function destroy(Request $request, Equipment $equipment): RedirectResponse
    {
        $equipmentName = $equipment->equipment_name;
        $parIcsNumber = $equipment->property_no;
        $propertyNumber = $equipment->property_number ?: '—';
        $equipment->delete();

        $this->activityNotifier->notifyAll(
            'Equipment deleted',
            "{$equipmentName} (PAR No. / ICS No.: {$parIcsNumber}; OS Property No.: {$propertyNumber}) was deleted by {$request->user()->full_name}.",
            route('equipment.index', [], false),
        );

        return redirect()->route('equipment.index')->with('success', 'Equipment deleted successfully.');
    }

    private function filteredInventory(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $division = trim((string) $request->query('division', ''));
        $equipmentName = trim((string) $request->query('equipment_name', ''));

        return Equipment::query()
            ->when($query !== '', fn ($queryBuilder) => $queryBuilder->where(function ($builder) use ($query) {
                foreach ([
                    'property_no',
                    'property_number',
                    'equipment_name',
                    'category',
                    'brand',
                    'model',
                    'serial_no',
                    'ink_cartridge_no',
                    'assigned_to',
                    'division',
                    'current_user',
                    'office',
                    'status',
                    'date_acquired',
                    'remarks',
                    'date_issued_to_bwc',
                    'recommendation',
                    'action_taken',
                    'operating_system',
                    'ram',
                    'processor',
                    'system_type',
                    'storage_capacity',
                    'wireless_lan_mac_address',
                    'antivirus_installed',
                    'ms_office_version',
                    'ms_office_licensed',
                    'software_inventory_pm_done',
                    'software_inventory_pm_date',
                    'created_at',
                ] as $column) {
                    $builder->orWhere($column, 'like', "%{$query}%");
                }
            }))
            ->when($category !== '', fn ($queryBuilder) => $queryBuilder->where('category', $category))
            ->when($division !== '', fn ($queryBuilder) => $queryBuilder->where('division', $division))
            ->when($equipmentName !== '', fn ($queryBuilder) => $queryBuilder->where('equipment_name', $equipmentName))
            ->latest();
    }

    /**
     * @return Collection<int, string>
     */
    private function equipmentNameOptions(): Collection
    {
        return Equipment::query()
            ->whereNotNull('equipment_name')
            ->where('equipment_name', '!=', '')
            ->distinct()
            ->orderBy('equipment_name')
            ->pluck('equipment_name');
    }

    /**
     * @return Collection<int, string>
     */
    private function equipmentFormOptions(): Collection
    {
        return $this->equipmentNameOptions()
            ->merge(self::EQUIPMENT_TYPES_WITHOUT_PROPERTY_NUMBER_WARNING)
            ->unique()
            ->sort()
            ->values();
    }

    private function inventoryHeaders(): array
    {
        return [
            'PAR No. / ICS No.',
            'OS Property No.',
            'Equipment',
            'Category',
            'Brand',
            'Model',
            'Serial No.',
            'Ink Cartridge No.',
            'Accountable Personnel',
            'Division',
            'Current User',
            'Area / Location',
            'Status',
            'Date Acquired',
            'Remarks',
        ];
    }

    private function inventoryRows(iterable $equipment): array
    {
        $rows = [];
        foreach ($equipment as $item) {
            $rows[] = [
                $item->property_no,
                $item->property_number,
                $item->equipment_name,
                $item->category,
                $item->brand,
                $item->model,
                $item->serial_no,
                $item->ink_cartridge_no,
                $item->assigned_to,
                $item->division,
                $item->current_user,
                $item->office,
                $item->status,
                optional($item->date_acquired)->format('Y-m-d'),
                $item->remarks,
            ];
        }

        return $rows;
    }

    private function createXlsx(iterable $equipment): string
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($zipPath === false) {
            throw new RuntimeException('Unable to create the Excel export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the Excel file.');
        }

        $headers = $this->inventoryHeaders();
        $rows = $this->inventoryRows($equipment);
        $sheetRows = [];
        $sheetRows[] = $this->xlsxRow($headers, 1, 1);
        foreach ($rows as $index => $row) {
            $sheetRows[] = $this->xlsxRow($row, $index + 2, 2);
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols><col min="1" max="'.count($headers).'" width="18" customWidth="1"/></cols>'
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'</worksheet>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Equipment Inventory" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="1"><font><sz val="10"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="justify" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="justify" vertical="top" wrapText="1"/></xf>'
            .'</cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        $content = file_get_contents($zipPath);
        @unlink($zipPath);
        if ($content === false) {
            throw new RuntimeException('Unable to read the Excel export.');
        }

        return $content;
    }

    private function xlsxRow(array $values, int $rowNumber, int $styleIndex): string
    {
        $cells = [];
        foreach (array_values($values) as $index => $value) {
            $column = '';
            $columnIndex = $index + 1;
            while ($columnIndex > 0) {
                $columnIndex--;
                $column = chr(65 + ($columnIndex % 26)).$column;
                $columnIndex = intdiv($columnIndex, 26);
            }
            $cells[] = '<c r="'.$column.$rowNumber.'" s="'.$styleIndex.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
        }

        return '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
    }

    private function createDocx(iterable $equipment): string
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'docx');
        if ($zipPath === false) {
            throw new RuntimeException('Unable to create the Word export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the Word file.');
        }

        $headers = $this->inventoryHeaders();
        $rows = array_merge([$headers], $this->inventoryRows($equipment));
        $tableRows = [];
        foreach ($rows as $rowIndex => $row) {
            $cells = [];
            foreach ($row as $value) {
                $shading = $rowIndex === 0 ? '<w:shd w:fill="DCE6F1"/>' : '';
                $cells[] = '<w:tc><w:tcPr>'.$shading.'<w:vAlign w:val="top"/></w:tcPr><w:p><w:pPr><w:jc w:val="both"/></w:pPr><w:r><w:t xml:space="preserve">'
                    .htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    .'</w:t></w:r></w:p></w:tc>';
            }
            $tableRows[] = '<w:tr>'.implode('', $cells).'</w:tr>';
        }

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body><w:p><w:r><w:t>Equipment Inventory</w:t></w:r></w:p>'
            .'<w:tbl><w:tblPr><w:tblBorders><w:top w:val="single" w:sz="4"/>'
            .'<w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/>'
            .'<w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/>'
            .'<w:insideV w:val="single" w:sz="4"/></w:tblBorders></w:tblPr>'
            .implode('', $tableRows).'</w:tbl><w:sectPr/></w:body></w:document>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .' <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>');
        $zip->addFromString('word/document.xml', $document);
        $zip->close();

        $content = file_get_contents($zipPath);
        @unlink($zipPath);
        if ($content === false) {
            throw new RuntimeException('Unable to read the Word export.');
        }

        return $content;
    }

    private function createPdf(iterable $equipment): string
    {
        $lines = ['Equipment Inventory'];
        $lines[] = implode(' | ', $this->inventoryHeaders());
        $inventoryRows = $this->inventoryRows($equipment);
        foreach ($inventoryRows as $row) {
            $lines[] = implode(' | ', array_map(
                fn ($value): string => trim((string) ($value ?? '')) ?: '-',
                $row
            ));
        }
        if (count($inventoryRows) === 0) {
            $lines[] = 'No equipment found.';
        }

        $stream = "BT\n/F1 9 Tf\n40 790 Td\n14 TL\n";
        foreach ($lines as $index => $line) {
            $stream .= $index === 0
                ? '('.$this->pdfEscape(substr($line, 0, 180)).") Tj\n"
                : $this->pdfJustifiedLine($line)." \n";
            if ($index < count($lines) - 1) {
                $stream .= "T*\n";
            }
        }
        $stream .= "ET\n";

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)." \n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            if ($offset === 0) {
                continue;
            }
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function pdfEscape(string $value): string
    {
        $value = str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            mb_convert_encoding($value, 'UTF-8', 'UTF-8')
        );

        return preg_replace('/[^\x20-\x7E]/', '?', $value) ?? '';
    }

    private function pdfJustifiedLine(string $line): string
    {
        $line = substr($line, 0, 180);
        $words = preg_split('/\s+/', trim($line)) ?: [];
        if (count($words) < 2) {
            return '('.$this->pdfEscape($line).') Tj';
        }

        $fontSize = 9;
        $availableWidth = 515;
        $textWidth = array_sum(array_map(
            fn (string $word): int => strlen($word),
            $words
        )) * $fontSize * 0.55;
        $extraPerGap = max(0, ($availableWidth - $textWidth) / (count($words) - 1));
        $adjustment = (int) round(-($extraPerGap * 1000) / $fontSize);

        $array = [];
        foreach ($words as $index => $word) {
            $array[] = '('.$this->pdfEscape($word).')';
            if ($index < count($words) - 1) {
                $array[] = (string) $adjustment;
            }
        }

        return '['.implode(' ', $array).'] TJ';
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate(array_merge($this->commonEquipmentRules(), [
            'property_number' => ['nullable', 'string', 'max:80'],
            'equipment_name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_no' => ['nullable', 'string', 'max:120'],
        ]));

        return $this->trimValidatedStrings($validated);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function commonEquipmentRules(): array
    {
        return [
            'property_no' => ['nullable', 'string', 'max:80'],
            'category' => ['required', 'string', 'max:100'],
            'ink_cartridge_no' => ['nullable', 'string', 'max:120'],
            'assigned_to' => ['nullable', 'string', 'max:150'],
            'division' => ['nullable', 'string', 'max:150'],
            'current_user' => ['nullable', 'string', 'max:150'],
            'office' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:Working,For Repair,Unserviceable,For Surrender,Surrendered'],
            'date_acquired' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'date_issued_to_bwc' => ['nullable', 'date'],
            'recommendation' => ['nullable', 'string', 'max:5000'],
            'action_taken' => ['nullable', 'string', 'max:5000'],
            'operating_system' => ['nullable', 'string', 'max:150'],
            'ram' => ['nullable', 'string', 'max:50'],
            'processor' => ['nullable', 'string', 'max:150'],
            'system_type' => ['nullable', 'string', 'max:20'],
            'storage_capacity' => ['nullable', 'string', 'max:100'],
            'wireless_lan_mac_address' => ['nullable', 'string', 'max:17'],
            'antivirus_installed' => ['nullable', 'boolean'],
            'ms_office_version' => ['nullable', 'string', 'max:100'],
            'ms_office_licensed' => ['nullable', 'boolean'],
            'software_inventory_pm_done' => ['nullable', 'boolean'],
            'software_inventory_pm_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedBatch(Request $request): array
    {
        $validated = $request->validate(array_merge($this->commonEquipmentRules(), [
            'property_number_mode' => ['required', 'in:same,different'],
            'shared_property_number' => ['nullable', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:equipment_name,property_number,brand,model,serial_no'],
            'items.*.equipment_name' => ['required', 'string', 'max:150'],
            'items.*.property_number' => ['nullable', 'string', 'max:80'],
            'items.*.brand' => ['nullable', 'string', 'max:100'],
            'items.*.model' => ['nullable', 'string', 'max:100'],
            'items.*.serial_no' => ['nullable', 'string', 'max:120'],
        ]));

        return $this->trimValidatedStrings($validated);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function trimValidatedStrings(array $validated): array
    {
        foreach ($validated as $key => $value) {
            if (is_string($value)) {
                $validated[$key] = trim($value);
            } elseif (is_array($value)) {
                $validated[$key] = $this->trimValidatedStrings($value);
            }
        }

        return $validated;
    }

    /**
     * @param  array<int, int>  $ignoreIds
     */
    private function hasMatchingPropertyNumber(?string $propertyNumber, array $ignoreIds, string $equipmentName): bool
    {
        foreach (self::EQUIPMENT_TYPES_WITHOUT_PROPERTY_NUMBER_WARNING as $equipmentType) {
            if (strcasecmp(trim($equipmentName), $equipmentType) === 0) {
                return false;
            }
        }

        $prefix = $this->propertyNumberPrefix($propertyNumber);
        if ($prefix === null) {
            return false;
        }

        return Equipment::query()
            ->whereNotNull('property_number')
            ->whereNotIn('id', $ignoreIds)
            ->pluck('property_number')
            ->contains(fn (string $existingPropertyNumber): bool => $this->propertyNumberPrefix($existingPropertyNumber) === $prefix);
    }

    private function propertyNumberPrefix(?string $propertyNumber): ?string
    {
        if ($propertyNumber === null || preg_match('/^(.+)\d{3}$/u', trim($propertyNumber), $matches) !== 1) {
            return null;
        }

        return mb_strtoupper($matches[1]);
    }

    private function propertyNumberWarning(): string
    {
        return 'Possible duplicate Property Number: an existing number has the same prefix before its final three digits. Please verify it is correct.';
    }
}
