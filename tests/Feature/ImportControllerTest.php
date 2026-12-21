<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_page_offers_google_sheets_alongside_file_upload(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('import'));

        $response->assertOk();
        $response->assertSee('name="import_file"', false);
        $response->assertSee('name="spreadsheet_url"', false);
        $response->assertSeeText('Anyone with the link');
        $response->assertSeeText('open the inventory tab and include its tab ID (gid) in the link.');
        $response->assertSeeText('PAR No. / ICS No. (optional)');
        $response->assertSeeText('OS Property No. (optional)');
    }

    public function test_imports_csv_from_public_and_published_google_sheets_links(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/spreadsheets/d/shared-id/export*' => Http::response(
                "\xEF\xBB\xBFPAR No. / ICS No.,Property No.,Equipment,Category,Model\nPAR-SHEET-001,PROP-SHEET-001,Laptop,Computer,Model 1",
                200,
                ['Content-Type' => 'text/csv']
            ),
            'docs.google.com/spreadsheets/d/e/published-id/pub*' => Http::response(
                "PAR No.,Property No.,Equipment,Category,Model\nPAR-SHEET-002,PROP-SHEET-002,Printer,Printer,Model 2",
                200,
                ['Content-Type' => 'text/csv']
            ),
        ]);
        Http::preventStrayRequests();

        $sharedResponse = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/shared-id/edit#gid=42',
            ]);

        $sharedResponse->assertOk();
        $sharedResponse->assertSeeText('Import completed successfully.');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'PAR-SHEET-001',
            'property_number' => 'PROP-SHEET-001',
            'equipment_name' => 'Laptop',
            'model' => 'Model 1',
        ]);
        Http::assertSent(fn (HttpRequest $request): bool => $request->url()
            === 'https://docs.google.com/spreadsheets/d/shared-id/export?format=csv&gid=42');

        $publishedResponse = $this->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/e/published-id/pubhtml?gid=7',
            ]);

        $publishedResponse->assertOk();
        $publishedResponse->assertSeeText('Import completed successfully.');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'PAR-SHEET-002',
            'property_number' => 'PROP-SHEET-002',
            'equipment_name' => 'Printer',
            'model' => 'Model 2',
        ]);
        Http::assertSent(fn (HttpRequest $request): bool => $request->url()
            === 'https://docs.google.com/spreadsheets/d/e/published-id/pub?output=csv&gid=7');
    }

    public function test_imports_google_sheet_with_the_recommended_inventory_headings(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/spreadsheets/d/recommended-headings/export*' => Http::response(
                implode("\n", [
                    'PAR No. / ICS No.,OS Property No.,Equipment,Category,Brand,Model,Serial No.,Ink Cartridge No.,Accountable Person,Division,Current User,Designated Area / Location,Status,Date Acquired,Remarks',
                    'PAR-SHEET-001,PROP-SHEET-001,Laptop,Computer Equipment,Dell,Latitude 7440,SERIAL-001,TONER-001,Alex Morgan,Finance,Jordan Lee,Finance Room,Working,2025-01-15,Quarterly review',
                ]),
                200,
                ['Content-Type' => 'text/csv']
            ),
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/recommended-headings/edit?gid=42',
            ]);

        $response->assertOk();
        $response->assertSeeText('Import completed successfully.');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'PAR-SHEET-001',
            'property_number' => 'PROP-SHEET-001',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'brand' => 'Dell',
            'model' => 'Latitude 7440',
            'serial_no' => 'SERIAL-001',
            'ink_cartridge_no' => 'TONER-001',
            'assigned_to' => 'Alex Morgan',
            'division' => 'Finance',
            'current_user' => 'Jordan Lee',
            'office' => 'Finance Room',
            'status' => 'Working',
            'remarks' => 'Quarterly review',
        ]);
        $equipment = Equipment::query()->where('property_number', 'PROP-SHEET-001')->firstOrFail();
        $this->assertSame('2025-01-15', $equipment->date_acquired->format('Y-m-d'));
    }

    public function test_imports_par_ics_and_property_numbers_as_separate_values(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent(
            'equipment.csv',
            "PAR No. / ICS No.,Property No.,Equipment,Category\nPAR-IMPORT,PROP-IMPORT,Laptop,Computer Equipment"
        );

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'import_file' => $file,
            ]);

        $response->assertOk();
        $response->assertSeeText('Import completed successfully.');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'PAR-IMPORT',
            'property_number' => 'PROP-IMPORT',
            'equipment_name' => 'Laptop',
        ]);
        $notification = $user->notifications()->firstOrFail();
        $this->assertSame('Inventory import completed', $notification->data['title']);
        $this->assertStringContainsString('1 added, 0 updated, 0 skipped.', $notification->data['message']);
    }

    public function test_imports_and_matches_multiple_equipment_records_with_one_par_ics_number(): void
    {
        $user = User::factory()->create();
        $csvHeaders = 'PAR No. / ICS No.,Equipment,Category,Serial No.,OS Property No.,Brand,Model';
        $initialCsv = implode("\n", [
            $csvHeaders,
            'PAR-BATCH-001,Monitor,Peripheral Devices,MON-001,OS-MON-001,Dell,P2422H',
            'PAR-BATCH-001,Keyboard,Peripheral Devices,KEY-001,OS-KEY-001,Logitech,K120',
        ]);
        $initialImport = UploadedFile::fake()->createWithContent('equipment.csv', $initialCsv);

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'import_file' => $initialImport,
            ]);

        $response->assertOk();
        $response->assertSeeText('Import completed successfully.');
        $this->assertSame(
            2,
            Equipment::query()->where('property_no', 'PAR-BATCH-001')->count()
        );

        $updatedCsv = implode("\n", [
            $csvHeaders,
            'PAR-BATCH-001,Monitor,Peripheral Devices,MON-001,OS-MON-001,Dell,P2422H Updated',
            'PAR-BATCH-001,Keyboard,Peripheral Devices,KEY-001,OS-KEY-001,Logitech,K120 Updated',
        ]);
        $updatedImport = UploadedFile::fake()->createWithContent('equipment.csv', $updatedCsv);
        $updateResponse = $this->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'import_file' => $updatedImport,
                'update_existing' => '1',
            ]);

        $updateResponse->assertOk();
        $this->assertSame(
            ['P2422H Updated', 'K120 Updated'],
            Equipment::query()
                ->where('property_no', 'PAR-BATCH-001')
                ->orderBy('id')
                ->pluck('model')
                ->all()
        );
        $this->assertSame(
            ['OS-MON-001', 'OS-KEY-001'],
            Equipment::query()
                ->where('property_no', 'PAR-BATCH-001')
                ->orderBy('id')
                ->pluck('property_number')
                ->all()
        );
    }

    public function test_imports_google_sheet_without_explicit_tab_id(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/spreadsheets/d/sheet-without-tab-id/export*' => Http::response(
                "PAR No. / ICS No.,Property No.,Equipment,Category\nPAR-SHEET-003,PROP-SHEET-003,Monitor,Computer",
                200,
                ['Content-Type' => 'text/csv']
            ),
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/sheet-without-tab-id/edit?usp=sharing',
            ]);

        $response->assertOk();
        $response->assertSeeText('Import completed successfully.');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'PAR-SHEET-003',
            'property_number' => 'PROP-SHEET-003',
            'equipment_name' => 'Monitor',
            'category' => 'Computer',
        ]);
        Http::assertSent(fn (HttpRequest $request): bool => $request->url()
            === 'https://docs.google.com/spreadsheets/d/sheet-without-tab-id/export?format=csv');
    }

    public function test_rejects_non_google_sheets_links_without_sending_a_request(): void
    {
        $user = User::factory()->create();
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://example.com/private.csv',
            ]);

        $response->assertOk();
        $response->assertSeeText('Enter a valid Google Sheets link that is shared publicly.');
        Http::assertNothingSent();
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_shows_access_error_when_google_sheets_is_not_public(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/*' => Http::response('Forbidden', 403),
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/private-id/edit',
            ]);

        $response->assertOk();
        $response->assertSeeText('Google Sheets denied access (HTTP 403).');
        $response->assertSeeText('A Google Workspace administrator may block public links.');
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_shows_spreadsheet_or_tab_error_when_google_returns_404(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/*' => Http::response('Not Found', 404),
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/missing-id/edit#gid=42',
            ]);

        $response->assertOk();
        $response->assertSeeText('Verify the spreadsheet URL, selected tab (gid), and public access.');
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_imports_property_number_without_a_par_ics_number(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/spreadsheets/d/sheet-without-tab-id/export*' => Http::response(
                "Property No.,Equipment,Category\nPROP-ONLY,Laptop,Computer",
                200,
                ['Content-Type' => 'text/csv']
            ),
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/sheet-without-tab-id/edit?usp=sharing',
            ]);

        $response->assertOk();
        $response->assertSeeText('Import completed successfully.');
        $this->assertDatabaseHas('equipment', [
            'property_no' => null,
            'property_number' => 'PROP-ONLY',
            'equipment_name' => 'Laptop',
            'category' => 'Computer',
        ]);
    }

    public function test_import_requires_equipment_and_category_headings(): void
    {
        $user = User::factory()->create();
        Http::fake([
            'docs.google.com/spreadsheets/d/sheet-without-tab-id/export*' => Http::response(
                "PAR No. / ICS No.,Property No.,Category\nPAR-ONLY,PROP-ONLY,Computer",
                200,
                ['Content-Type' => 'text/csv']
            ),
        ]);
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->from(route('import'))
            ->followingRedirects()
            ->post(route('import.store'), [
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/sheet-without-tab-id/edit?usp=sharing',
            ]);

        $response->assertOk();
        $response->assertSeeText('Required column missing: Equipment. The first row must contain this heading.');
        $this->assertDatabaseCount('equipment', 0);
    }
}
