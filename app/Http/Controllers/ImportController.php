<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Services\SystemActivityNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;
use ZipArchive;

class ImportController extends Controller
{
    public function __construct(private SystemActivityNotifier $activityNotifier) {}

    public function show()
    {
        return view('import');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => ['nullable', 'required_without:spreadsheet_url', 'file', 'extensions:xlsx,docx,csv', 'max:10240'],
            'spreadsheet_url' => ['nullable', 'required_without:import_file', 'string', 'max:2048'],
        ]);

        try {
            $spreadsheetUrl = trim((string) $request->input('spreadsheet_url', ''));
            if ($spreadsheetUrl !== '') {
                $rows = $this->readGoogleSpreadsheet($spreadsheetUrl);
            } else {
                $file = $request->file('import_file');
                if (! $file) {
                    throw new RuntimeException('Upload a file or enter a Google Sheets link.');
                }

                $extension = strtolower($file->getClientOriginalExtension());
                $rows = match ($extension) {
                    'xlsx' => $this->readXlsx($file->getRealPath()),
                    'docx' => $this->readDocx($file->getRealPath()),
                    default => $this->readCsv($file->getRealPath()),
                };
            }

            if (count($rows) < 2) {
                return back()->withErrors('No data rows were found. Put column headings in the first row.');
            }

            $aliases = [
                'property_no' => ['par no ics no', 'par no', 'ics no', 'par ics no'],
                'property_number' => ['property no', 'property number', 'asset property no', 'os property no', 'os property number'],
                'equipment_name' => ['equipment', 'equipment name', 'item', 'item name', 'description', 'particulars', 'device'],
                'category' => ['category', 'type', 'equipment category', 'classification'],
                'brand' => ['brand', 'manufacturer', 'make'],
                'model' => ['model', 'model no', 'model number'],
                'serial_no' => ['serial no', 'serial number', 'serial', 'sn'],
                'ink_cartridge_no' => ['ink cartridge no', 'ink cartridge number', 'cartridge no', 'cartridge number', 'toner no', 'toner number'],
                'assigned_to' => ['assigned to', 'assigned', 'user', 'end user', 'accountable person', 'personnel'],
                'division' => ['division', 'div', 'department division'],
                'current_user' => ['current user', 'currently used by', 'person using', 'person currently using', 'name of current user', 'actual user'],
                'office' => ['office', 'department', 'section', 'unit', 'location', 'designated area', 'designated area location', 'designated location', 'area location'],
                'status' => ['status', 'condition', 'state'],
                'date_acquired' => ['date acquired', 'acquisition date', 'date purchased', 'purchase date', 'date'],
                'remarks' => ['remarks', 'remark', 'notes', 'comments'],
            ];

            $map = [];
            foreach ($rows[0] as $index => $header) {
                $normalized = $this->normalizeHeader((string) $header);
                foreach ($aliases as $field => $names) {
                    if (in_array($normalized, $names, true) || $normalized === $field) {
                        $map[$field] = $index;
                        break;
                    }
                }
            }

            $requiredColumns = [
                'equipment_name' => 'Equipment',
                'category' => 'Category',
            ];
            foreach ($requiredColumns as $field => $label) {
                if (! isset($map[$field])) {
                    $message = 'Required column missing: '.rtrim($label, '.').'. The first row must contain this heading.';
                    if ($spreadsheetUrl !== '') {
                        $message .= ' Make sure the Google Sheets link selects the inventory worksheet by including its tab ID (gid), for example #gid=123456789.';
                    }

                    return back()->withErrors($message);
                }
            }

            $propertyNoRowCounts = [];
            foreach (array_slice($rows, 1) as $row) {
                if (! isset($map['property_no'])) {
                    continue;
                }

                $propertyNo = trim((string) ($row[$map['property_no']] ?? ''));
                if ($propertyNo !== '') {
                    $propertyNoRowCounts[$propertyNo] = ($propertyNoRowCounts[$propertyNo] ?? 0) + 1;
                }
            }

            $existingEquipmentByPropertyNumber = [];
            $inserted = $updated = $skipped = 0;
            foreach (array_slice($rows, 1) as $row) {
                $data = [];
                foreach ($aliases as $field => $names) {
                    $data[$field] = isset($map[$field], $row[$map[$field]]) ? trim((string) $row[$map[$field]]) : '';
                }

                if ($data['equipment_name'] === '' || $data['category'] === '') {
                    $skipped++;

                    continue;
                }
                $data['property_no'] = $data['property_no'] !== '' ? $data['property_no'] : null;
                if (isset($map['property_number'])) {
                    $data['property_number'] = $data['property_number'] !== '' ? $data['property_number'] : null;
                } else {
                    unset($data['property_number']);
                }
                $data['date_acquired'] = $this->parseDate($data['date_acquired']);
                $data['status'] = $data['status'] !== '' ? $data['status'] : 'Working';

                $existingRecords = new Collection;
                if ($data['property_no'] !== null) {
                    $propertyNo = $data['property_no'];
                    if (! array_key_exists($propertyNo, $existingEquipmentByPropertyNumber)) {
                        $existingEquipmentByPropertyNumber[$propertyNo] = Equipment::query()
                            ->where('property_no', $propertyNo)
                            ->get();
                    }
                    $existingRecords = $existingEquipmentByPropertyNumber[$propertyNo];
                }

                $preferEquipmentIdentity = $existingRecords->count() > 1
                    || ($data['property_no'] !== null && ($propertyNoRowCounts[$data['property_no']] ?? 0) > 1);
                $existing = $this->findExistingEquipmentForImport(
                    $existingRecords,
                    $data,
                    $preferEquipmentIdentity
                );
                if ($existing) {
                    if (! $request->boolean('update_existing')) {
                        $skipped++;

                        continue;
                    }
                    DB::transaction(function () use ($existing, $data): void {
                        $lockedEquipment = Equipment::query()
                            ->lockForUpdate()
                            ->findOrFail($existing->id);
                        $lockedEquipment->recordUpdateHistory();
                        $lockedEquipment->update($data);
                    });
                    $updated++;
                } else {
                    Equipment::create($data);
                    $inserted++;
                }
            }

        } catch (Throwable $exception) {
            return back()->withErrors($exception->getMessage());
        }

        if ($inserted + $updated > 0) {
            $this->activityNotifier->notifyAll(
                'Inventory import completed',
                "{$request->user()->full_name} imported equipment: {$inserted} added, {$updated} updated, {$skipped} skipped.",
                route('equipment.index', [], false),
            );
        }

        return back()
            ->with('success', 'Import completed successfully.')
            ->with('stats', compact('inserted', 'updated', 'skipped'));
    }

    /**
     * @param  Collection<int, Equipment>  $existingRecords
     * @param  array<string, mixed>  $data
     */
    private function findExistingEquipmentForImport(
        Collection $existingRecords,
        array $data,
        bool $preferEquipmentIdentity
    ): ?Equipment {
        if ($existingRecords->isEmpty()) {
            return null;
        }

        if (! $preferEquipmentIdentity && $existingRecords->count() === 1) {
            return $existingRecords->first();
        }

        $serialNumber = trim((string) ($data['serial_no'] ?? ''));
        if ($serialNumber !== '') {
            $serialMatches = $existingRecords
                ->where('serial_no', $serialNumber)
                ->values();

            if ($serialMatches->count() === 1) {
                return $serialMatches->first();
            }
        }

        $matches = $existingRecords;
        foreach (['equipment_name', 'brand', 'model'] as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            if ($value !== '') {
                $matches = $matches->where($field, $value)->values();
            }
        }

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function normalizeHeader(string $value): string
    {
        $value = strtolower(trim(str_replace("\xEF\xBB\xBF", '', $value)));
        $value = str_replace(["\n", "\r", "\t", '_', '-', '.', ':', '/'], ' ', $value);

        return preg_replace('/\s+/', ' ', trim($value)) ?? '';
    }

    private function readGoogleSpreadsheet(string $url): array
    {
        $parts = parse_url($url);
        if (
            ! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== 'docs.google.com'
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)
        ) {
            throw new RuntimeException('Enter a valid Google Sheets link that is shared publicly.');
        }

        $path = $parts['path'] ?? '';
        $published = false;
        if (preg_match('#^/spreadsheets/(?:u/\d+/)?d/([A-Za-z0-9_-]+)(?:/(?:edit|view))?/?$#', $path, $match)) {
            $spreadsheetId = $match[1];
        } elseif (preg_match('#^/spreadsheets/(?:u/\d+/)?d/e/([A-Za-z0-9_-]+)/(?:pub|pubhtml)/?$#', $path, $match)) {
            $spreadsheetId = $match[1];
            $published = true;
        } else {
            throw new RuntimeException('Enter a valid Google Sheets share or published link.');
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $fragment = [];
        parse_str($parts['fragment'] ?? '', $fragment);
        $gid = $query['gid'] ?? $fragment['gid'] ?? null;
        if ($gid !== null && ((! is_string($gid) && ! is_int($gid)) || ! ctype_digit((string) $gid))) {
            throw new RuntimeException('The Google Sheets link contains an invalid sheet tab ID.');
        }

        $exportUrl = $published
            ? "https://docs.google.com/spreadsheets/d/e/{$spreadsheetId}/pub?output=csv"
            : "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export?format=csv";
        if ($gid !== null) {
            $exportUrl .= '&gid='.rawurlencode((string) $gid);
        }

        try {
            $response = Http::accept('text/csv')
                ->connectTimeout(5)
                ->timeout(20)
                ->get($exportUrl);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Could not connect to Google Sheets. Try again later.', previous: $exception);
        }

        if (! $response->successful()) {
            $status = $response->status();
            $message = match (true) {
                in_array($status, [401, 403], true) => "Google Sheets denied access (HTTP {$status}). Confirm the sheet is shared as “Anyone with the link” with Viewer access, or published to the web. A Google Workspace administrator may block public links.",
                $status === 404 => 'Google Sheets returned HTTP 404. Verify the spreadsheet URL, selected tab (gid), and public access.',
                default => "Google Sheets returned HTTP {$status} while exporting the spreadsheet. Verify the link and sharing settings, then try again.",
            };

            throw new RuntimeException($message);
        }

        $content = $response->body();
        if (strlen($content) > 10 * 1024 * 1024) {
            throw new RuntimeException('The Google Sheet export is larger than the 10 MB import limit.');
        }
        if (preg_match('/^\s*<(?:!doctype\s+html|html)\b/i', $content)) {
            throw new RuntimeException('Google Sheets did not return CSV data. Check that the spreadsheet is publicly accessible.');
        }

        return $this->readCsvContent($content);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new RuntimeException('The CSV file could not be read.');
        }

        return $this->readCsvHandle($handle);
    }

    private function readCsvContent(string $content): array
    {
        $handle = fopen('php://temp', 'r+');
        if (! $handle) {
            throw new RuntimeException('The Google Sheets CSV data could not be read.');
        }
        if (fwrite($handle, $content) !== strlen($content)) {
            fclose($handle);
            throw new RuntimeException('The Google Sheets CSV data could not be read.');
        }
        rewind($handle);

        return $this->readCsvHandle($handle);
    }

    /**
     * @param  resource  $handle
     * @return array<int, array<int, string|null>>
     */
    private function readCsvHandle($handle): array
    {
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive is required to read Excel files.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The Excel file could not be opened.');
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = @simplexml_load_string($sharedXml);
            if ($xml) {
                foreach ($xml->si as $item) {
                    $shared[] = isset($item->t) ? (string) $item->t : implode('', array_map(fn ($run) => (string) $run->t, $item->r));
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            throw new RuntimeException('The first worksheet could not be read.');
        }
        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet) {
            throw new RuntimeException('Worksheet XML is invalid.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                preg_match('/([A-Z]+)(\d+)/', (string) $cell['r'], $match);
                $column = 0;
                foreach (str_split($match[1] ?? 'A') as $character) {
                    $column = $column * 26 + (ord($character) - 64);
                }
                $column--;
                $value = isset($cell->v) ? (string) $cell->v : '';
                if ((string) $cell['t'] === 's') {
                    $value = $shared[(int) $value] ?? '';
                } elseif ((string) $cell['t'] === 'inlineStr') {
                    $value = (string) $cell->is->t;
                }
                $cells[$column] = $value;
            }
            if ($cells !== []) {
                ksort($cells);
                $rows[] = array_values($cells);
            }
        }

        return $rows;
    }

    private function readDocx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive is required to read Word files.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The Word file could not be opened.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new RuntimeException('Invalid Word document.');
        }
        $document = @simplexml_load_string($xml);
        if (! $document) {
            throw new RuntimeException('Word document XML is invalid.');
        }

        $namespace = $document->getDocNamespaces(true);
        $wordNamespace = $namespace['w'] ?? 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $document->registerXPathNamespace('w', $wordNamespace);
        $rows = [];
        foreach ($document->xpath('//w:tbl/w:tr') as $tableRow) {
            $cells = [];
            foreach ($tableRow->xpath('./w:tc') as $cell) {
                $text = [];
                foreach ($cell->xpath('.//w:t') as $node) {
                    $text[] = (string) $node;
                }
                $cells[] = trim(implode('', $text));
            }
            $rows[] = $cells;
        }
        if ($rows === []) {
            throw new RuntimeException('No table was found in the Word document.');
        }

        return $rows;
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $value, $match)) {
            return sprintf('%04d-%02d-%02d', $match[1], $match[2], $match[3]);
        }
        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }
}
