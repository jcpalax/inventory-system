<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentUpdateHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EquipmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_asset_modal_button_returns_json_success_after_saving(): void
    {
        $user = User::factory()->create();

        $inventory = $this->actingAs($user)->get(route('equipment.index'));
        $inventory->assertOk();
        $inventory->assertSee('data-modal-url="'.route('equipment.create').'"', false);
        $inventory->assertSeeText('＋ Add Asset');

        $response = $this->actingAs($user)->postJson(route('equipment.store'), [
            'property_no' => 'ICT-MODAL-001',
            'property_number_mode' => 'same',
            'shared_property_number' => 'PROP-MODAL-001',
            'items' => [[
                'equipment_name' => 'Desktop',
                'property_number' => '',
                'serial_no' => 'SER-MODAL-001',
                'brand' => 'Dell',
                'model' => 'OptiPlex',
            ]],
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Equipment added successfully.',
        ]);
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-MODAL-001',
            'property_number' => 'PROP-MODAL-001',
            'equipment_name' => 'Desktop',
        ]);
    }

    public function test_clicking_accountable_person_shows_their_equipment_location_and_current_users(): void
    {
        $user = User::factory()->create();

        Equipment::create([
            'property_no' => 'ICT-001',
            'property_number' => 'PROP-001',
            'equipment_name' => 'Laptop',
            'category' => 'Computer',
            'assigned_to' => 'Alex Morgan',
            'division' => 'Finance',
            'current_user' => 'Jordan Lee',
            'office' => 'Finance Office',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-002',
            'property_number' => 'PROP-002',
            'equipment_name' => 'Desktop',
            'category' => 'Computer',
            'assigned_to' => 'Alex Morgan',
            'current_user' => 'Casey Nguyen',
            'office' => 'Records Room',
            'status' => 'For Repair',
        ]);
        Equipment::create([
            'property_no' => 'ICT-003',
            'property_number' => 'PROP-003',
            'equipment_name' => 'Printer',
            'category' => 'Printer',
            'assigned_to' => 'Taylor Reed',
            'current_user' => 'Taylor Reed',
            'office' => 'IT Office',
            'status' => 'Working',
        ]);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertOk();
        $this->assertSame(1, substr_count(
            $dashboard->getContent(),
            'href="'.asset('css/inventory.css').'"'
        ));
        $dashboard->assertSeeText('Inventory Overview');
        $dashboard->assertSee('class="overview-card overview-working"', false);
        $dashboard->assertSee('class="overview-card overview-repair"', false);
        $dashboard->assertSee('>2</strong>', false);
        $dashboard->assertSee('>1</strong>', false);
        $dashboard->assertSeeText('Equipment by Status');
        $dashboard->assertSee('style="width: 66.7%"', false);
        $dashboard->assertSee('style="width: 33.3%"', false);
        $dashboard->assertDontSeeText('ICT-001');
        $dashboard->assertSee(route('equipment.index'), false);

        $inventory = $this->get(route('equipment.index'));
        $inventory->assertOk();
        $inventory->assertSeeText('ICT-001');
        $inventory->assertSeeText('Maintenance & Repairs');
        $inventory->assertSeeText('Export');
        $inventory->assertSeeText('Export Excel');
        $inventory->assertDontSeeText('Import Excel / Word / CSV');
        $inventory->assertDontSeeText('Export Word');
        $inventory->assertDontSeeText('Export PDF');
        $inventory->assertSee(route('personnel.equipment', ['personnel' => 'Alex Morgan']), false);

        $maintenance = $this->get(route('maintenance'));
        $maintenance->assertOk();
        $maintenance->assertSeeText('Maintenance & Repairs');
        $maintenance->assertSee('name="q"', false);
        $maintenance->assertSeeText('Unserviceable');
        $maintenance->assertSeeText('Surrendered');
        $maintenance->assertDontSee('placeholder="Search any equipment detail..."', false);
        $maintenance->assertDontSeeText('＋ Add Equipment');

        $response = $this->get(route('personnel.equipment', ['personnel' => 'Alex Morgan']));

        $response->assertOk();
        $response->assertSeeText('OS Property No.');
        $response->assertSeeText('PAR No. / ICS No.');
        $response->assertSeeText('PROP-001');
        $response->assertSeeText('ICT-001');
        $response->assertSeeText('PROP-002');
        $response->assertSeeText('ICT-002');
        $response->assertDontSeeText('PROP-003');
        $response->assertSeeText('ICT-001');
        $response->assertSeeText('ICT-002');
        $response->assertSeeText('Finance Office');
        $response->assertSeeText('Finance');
        $response->assertSeeText('Records Room');
        $response->assertSeeText('Jordan Lee');
        $response->assertSeeText('Casey Nguyen');
        $response->assertSee(route('equipment.index'), false);
        $response->assertSeeText('Back to Equipment Inventory');
        $response->assertSee('data-print-page', false);
        $response->assertSee('js/personnel-equipment.js', false);
        $response->assertDontSeeText('ICT-003');
        $response->assertDontSeeText('Taylor Reed');
    }

    public function test_equipment_form_saves_division_current_user_and_designated_location(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $form = $this->get(route('equipment.create'));
        $form->assertOk();
        $form->assertSee('name="division"', false);
        $form->assertSee('name="category"', false);
        $form->assertSeeText('Computer Equipment');
        $form->assertSeeText('Peripheral Devices');
        $form->assertSeeText('Office Equipment');
        $form->assertSeeText('Network Equipment');
        $form->assertSee('data-uppercase', false);
        $form->assertSee('js/equipment-form.js', false);
        $form->assertDontSee('DOMContentLoaded');

        $response = $this->followingRedirects()->post(route('equipment.store'), [
            'property_no' => 'ICT-004',
            'equipment_name' => 'Projector',
            'category' => 'Presentation',
            'assigned_to' => 'Alex Morgan',
            'division' => 'ICT Services',
            'current_user' => 'Jordan Lee',
            'office' => 'Conference Room',
            'status' => 'Working',
        ]);

        $response->assertOk();
        $response->assertSeeText('Equipment added successfully.');
        $response->assertSee('role="status"', false);
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-004',
            'division' => 'ICT Services',
            'current_user' => 'Jordan Lee',
            'office' => 'Conference Room',
            'status' => 'Working',
        ]);
    }

    public function test_equipment_name_dropdown_suggests_existing_names_and_accepts_new_names(): void
    {
        $user = User::factory()->create();
        $desktopEquipment = Equipment::create([
            'property_no' => 'ICT-DATALIST-1',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-DATALIST-2',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $form = $this->actingAs($user)->get(route('equipment.create'));

        $form->assertOk();
        $form->assertSee('list="equipment-name-options"', false);
        $form->assertSee('<datalist id="equipment-name-options">', false);
        $form->assertSee('<option value="Desktop Computer"></option>', false);
        $form->assertSee('<option value="Laptop"></option>', false);
        $form->assertSeeText('Select an existing equipment name or type a new one.');
        $form->assertDontSee('<select name="equipment_name"', false);

        $editForm = $this->get(route('equipment.edit', $desktopEquipment));
        $editForm->assertOk();
        $editForm->assertSee('list="equipment-name-options"', false);
        $editForm->assertSee('<option value="Desktop Computer"></option>', false);
    }

    public function test_equipment_form_offers_accessory_types_and_equipment_details(): void
    {
        $form = $this->actingAs(User::factory()->create())
            ->get(route('equipment.create'));

        $form->assertOk();
        foreach (['UPS', 'Monitor', 'Keyboard', 'Mouse', 'Webcam', 'Headphones', 'Wi-Fi Dongle'] as $equipmentType) {
            $form->assertSee('<option value="'.$equipmentType.'"></option>', false);
        }
        foreach ([
            'items[0][property_number]',
            'items[0][serial_no]',
            'items[0][brand]',
            'items[0][model]',
        ] as $fieldName) {
            $form->assertSee('name="'.$fieldName.'"', false);
        }
        $form->assertSee('name="shared_property_number"', false);
        $form->assertSeeText('OS Property No. (optional)');
        $form->assertSee('name="property_number_mode" value="same"', false);
        $form->assertSee('name="property_number_mode" value="different"', false);
        $form->assertSee('data-add-equipment-item', false);
    }

    public static function equipmentBatchPropertyNumberModes(): array
    {
        return [
            'shared number' => [
                'same',
                'OS-SHARED-001',
                [
                    [
                        'equipment_name' => 'Monitor',
                        'property_number' => null,
                        'brand' => 'Dell',
                        'model' => 'P2422H',
                        'serial_no' => 'MON-001',
                    ],
                    [
                        'equipment_name' => 'Monitor',
                        'property_number' => null,
                        'brand' => 'Dell',
                        'model' => 'P2422H',
                        'serial_no' => 'MON-002',
                    ],
                ],
                ['OS-SHARED-001', 'OS-SHARED-001'],
            ],
            'different numbers' => [
                'different',
                null,
                [
                    [
                        'equipment_name' => 'Monitor',
                        'property_number' => 'OS-MON-001',
                        'brand' => 'Dell',
                        'model' => 'P2422H',
                        'serial_no' => 'MON-001',
                    ],
                    [
                        'equipment_name' => 'Keyboard',
                        'property_number' => 'OS-KEY-002',
                        'brand' => 'Logitech',
                        'model' => 'K120',
                        'serial_no' => 'KEY-002',
                    ],
                ],
                ['OS-MON-001', 'OS-KEY-002'],
            ],
        ];
    }

    #[DataProvider('equipmentBatchPropertyNumberModes')]
    public function test_equipment_batch_creates_records_with_shared_or_distinct_os_property_numbers(
        string $propertyNumberMode,
        ?string $sharedPropertyNumber,
        array $items,
        array $expectedPropertyNumbers
    ): void {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('equipment.store'), [
                'property_no' => 'PAR-BATCH-001',
                'property_number_mode' => $propertyNumberMode,
                'shared_property_number' => $sharedPropertyNumber,
                'items' => $items,
                'category' => 'Peripheral Devices',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertSeeText('2 equipment items added successfully.');
        $equipmentItems = Equipment::query()
            ->where('property_no', 'PAR-BATCH-001')
            ->orderBy('id')
            ->get();
        $this->assertSame(2, $equipmentItems->count());
        $this->assertSame($expectedPropertyNumbers, $equipmentItems->pluck('property_number')->all());
        $this->assertSame(
            array_column($items, 'serial_no'),
            $equipmentItems->pluck('serial_no')->all()
        );
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_equipment_batch_validates_every_item_before_creating_records(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('equipment.store'), [
            'property_no' => 'PAR-BATCH-INVALID',
            'property_number_mode' => 'different',
            'category' => 'Peripheral Devices',
            'status' => 'Working',
            'items' => [
                [
                    'equipment_name' => 'Monitor',
                    'property_number' => 'OS-MON-001',
                    'serial_no' => 'MON-001',
                ],
                [
                    'property_number' => 'OS-KEY-002',
                    'serial_no' => 'KEY-002',
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('items.1.equipment_name');
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_equipment_addition_sends_a_saved_notification_to_every_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($user)->post(route('equipment.store'), [
            'property_no' => 'ICT-ACTIVITY-1',
            'property_number' => 'PROP-ACTIVITY-1',
            'equipment_name' => 'Network switch',
            'category' => 'Network Equipment',
            'status' => 'Working',
        ]);

        $response->assertRedirect(route('equipment.index'));
        $this->assertDatabaseCount('notifications', 2);

        foreach ([$user, $otherUser] as $recipient) {
            $notification = $recipient->notifications()->firstOrFail();
            $this->assertSame('New equipment added', $notification->data['title']);
            $this->assertStringContainsString('Network switch (PAR No. / ICS No.: ICT-ACTIVITY-1; OS Property No.: PROP-ACTIVITY-1)', $notification->data['message']);
            $this->assertSame('/equipment', $notification->data['url']);
        }
    }

    public function test_printer_form_shows_and_saves_the_ink_cartridge_number(): void
    {
        $user = User::factory()->create();

        $form = $this->actingAs($user)->get(route('equipment.create'));
        $form->assertOk();
        $form->assertSee('name="ink_cartridge_no"', false);
        $form->assertSee('Ink Cartridge No.', false);

        $response = $this->followingRedirects()->post(route('equipment.store'), [
            'property_no' => 'ICT-007',
            'equipment_name' => 'Laser Printer',
            'category' => 'Printer',
            'ink_cartridge_no' => 'CF226A',
            'status' => 'Working',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-007',
            'category' => 'Printer',
            'ink_cartridge_no' => 'CF226A',
        ]);
    }

    public function test_equipment_form_saves_asset_directory_details(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $form = $this->get(route('equipment.create'));
        $form->assertOk();
        foreach ([
            'property_no',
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
        ] as $field) {
            $form->assertSee('name="'.$field.'"', false);
        }
        $form->assertSee('name="items[0][property_number]"', false);
        $form->assertSee('PAR No. / ICS No.', false);
        $form->assertSee('OS Property No.', false);

        $response = $this->post(route('equipment.store'), [
            'property_no' => 'ICT-DETAILS',
            'property_number' => 'PROP-DETAILS',
            'equipment_name' => 'Office Laptop',
            'category' => 'Computer Equipment',
            'date_issued_to_bwc' => '2025-02-01',
            'date_acquired' => '2025-01-15',
            'status' => 'Working',
            'remarks' => 'Assigned laptop',
            'recommendation' => 'Replace battery soon',
            'action_taken' => 'Battery replaced',
            'operating_system' => 'Windows 11 Pro',
            'ram' => '16 GB',
            'processor' => 'Intel Core i7',
            'system_type' => '64-bit',
            'storage_capacity' => '512 GB SSD',
            'wireless_lan_mac_address' => '00:1A:2B:3C:4D:5E',
            'antivirus_installed' => '1',
            'ms_office_version' => 'Microsoft 365',
            'ms_office_licensed' => '0',
            'software_inventory_pm_done' => '1',
            'software_inventory_pm_date' => '2025-03-01',
        ]);

        $response->assertRedirect(route('equipment.index'));
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-DETAILS',
            'property_number' => 'PROP-DETAILS',
            'recommendation' => 'Replace battery soon',
            'action_taken' => 'Battery replaced',
            'operating_system' => 'Windows 11 Pro',
            'ram' => '16 GB',
            'processor' => 'Intel Core i7',
            'system_type' => '64-bit',
            'storage_capacity' => '512 GB SSD',
            'wireless_lan_mac_address' => '00:1A:2B:3C:4D:5E',
            'antivirus_installed' => 1,
            'ms_office_version' => 'Microsoft 365',
            'ms_office_licensed' => 0,
            'software_inventory_pm_done' => 1,
        ]);
        $equipment = Equipment::query()->where('property_no', 'ICT-DETAILS')->firstOrFail();
        $this->assertSame('2025-02-01', $equipment->date_issued_to_bwc->format('Y-m-d'));
        $this->assertSame('2025-03-01', $equipment->software_inventory_pm_date->format('Y-m-d'));
    }

    public function test_equipment_form_accepts_multiple_equipment_records_without_par_ics_numbers(): void
    {
        $user = User::factory()->create();

        foreach (['ICT-OPTIONAL-1', 'ICT-OPTIONAL-2'] as $propertyNumber) {
            $response = $this->actingAs($user)->post(route('equipment.store'), [
                'property_number' => $propertyNumber,
                'equipment_name' => 'Office Laptop',
                'category' => 'Computer Equipment',
                'status' => 'Working',
            ]);

            $response->assertRedirect(route('equipment.index'));
            $this->assertDatabaseHas('equipment', [
                'property_no' => null,
                'property_number' => $propertyNumber,
            ]);
        }

        $this->assertSame(2, Equipment::query()->whereNull('property_no')->count());
    }

    public function test_equipment_update_can_clear_the_par_ics_number(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-CLEAR-PAR',
            'equipment_name' => 'Office Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)->put(route('equipment.update', $equipment), [
            'property_no' => '',
            'equipment_name' => 'Office Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response->assertRedirect(route('equipment.index'));
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'property_no' => null,
        ]);
    }

    public function test_equipment_form_rejects_invalid_asset_yes_no_values(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('equipment.store'), [
            'property_no' => 'ICT-INVALID-DETAIL',
            'equipment_name' => 'Office Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
            'antivirus_installed' => 'sometimes',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('antivirus_installed');
        $this->assertDatabaseMissing('equipment', [
            'property_no' => 'ICT-INVALID-DETAIL',
        ]);
    }

    public function test_equipment_form_accepts_duplicate_property_numbers_with_identical_details(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PROP-EXISTING',
            'property_number' => 'PROP-DUPLICATE',
            'equipment_name' => 'Identical Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)->post(route('equipment.store'), [
            'property_no' => 'ICT-PROP-NEW',
            'property_number' => 'PROP-DUPLICATE',
            'equipment_name' => 'Identical Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response->assertRedirect(route('equipment.index'));
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-PROP-NEW',
            'property_number' => 'PROP-DUPLICATE',
            'equipment_name' => 'Identical Laptop',
        ]);
        $this->assertSame(
            2,
            Equipment::query()->where('property_number', 'PROP-DUPLICATE')->count()
        );
    }

    public static function equipmentTypesWithoutPropertyNumberWarnings(): array
    {
        return [
            'UPS' => ['UPS'],
            'Monitor' => ['Monitor'],
            'Keyboard' => ['Keyboard'],
            'Mouse' => ['Mouse'],
            'Webcam' => ['Webcam'],
            'Headphones' => ['Headphones'],
            'Wi-Fi Dongle' => ['Wi-Fi Dongle'],
        ];
    }

    #[DataProvider('equipmentTypesWithoutPropertyNumberWarnings')]
    public function test_equipment_types_allow_duplicate_property_numbers_without_a_warning(string $equipmentName): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PROP-EXISTING',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Existing Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('equipment.store'), [
                'property_no' => 'ICT-PROP-NEW',
                'property_number' => 'PROP-123-456',
                'equipment_name' => $equipmentName,
                'category' => 'Peripheral Devices',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertDontSeeText('Possible duplicate Property Number');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-PROP-NEW',
            'property_number' => 'PROP-123-456',
            'equipment_name' => $equipmentName,
        ]);
        $this->assertSame(
            2,
            Equipment::query()->where('property_number', 'PROP-123-456')->count()
        );
    }

    public function test_equipment_update_allows_duplicate_property_numbers_for_accessories_without_a_warning(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PROP-EXISTING',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Existing Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $monitor = Equipment::create([
            'property_no' => 'ICT-MONITOR',
            'property_number' => 'OTHER-987-654',
            'equipment_name' => 'Monitor',
            'category' => 'Peripheral Devices',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->put(route('equipment.update', $monitor), [
                'property_no' => 'ICT-MONITOR',
                'property_number' => 'PROP-123-456',
                'equipment_name' => 'Monitor',
                'category' => 'Peripheral Devices',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertDontSeeText('Possible duplicate Property Number');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-MONITOR',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Monitor',
        ]);
    }

    public function test_equipment_form_warns_after_saving_a_property_number_with_an_existing_prefix(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PROP-EXISTING',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Existing Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('equipment.store'), [
                'property_no' => 'ICT-PROP-NEW',
                'property_number' => 'PROP-123-789',
                'equipment_name' => 'New Laptop',
                'category' => 'Computer Equipment',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertSeeText('Possible duplicate Property Number');
        $response->assertSee('name="property_number"', false);
        $response->assertSee('value="PROP-123-789"', false);
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-PROP-NEW',
            'property_number' => 'PROP-123-789',
        ]);
    }

    public function test_equipment_form_does_not_warn_for_a_property_number_with_only_digits_in_common(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PROP-EXISTING',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Existing Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('equipment.store'), [
                'property_no' => 'ICT-PROP-NEW',
                'property_number' => 'ASSET-987-123',
                'equipment_name' => 'New Laptop',
                'category' => 'Computer Equipment',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertDontSeeText('Possible duplicate Property Number');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-PROP-NEW',
            'property_number' => 'ASSET-987-123',
        ]);
    }

    public function test_equipment_update_warns_for_a_property_number_with_an_existing_prefix(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PROP-EXISTING',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Existing Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $equipment = Equipment::create([
            'property_no' => 'ICT-PROP-TO-UPDATE',
            'property_number' => 'OTHER-987-654',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->put(route('equipment.update', $equipment), [
                'property_no' => 'ICT-PROP-TO-UPDATE',
                'property_number' => 'PROP-123-789',
                'equipment_name' => 'Laptop',
                'category' => 'Computer Equipment',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertSeeText('Possible duplicate Property Number');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-PROP-TO-UPDATE',
            'property_number' => 'PROP-123-789',
        ]);
    }

    public function test_equipment_update_does_not_warn_about_its_own_property_number(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PROP-TO-UPDATE',
            'property_number' => 'PROP-123-456',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->put(route('equipment.update', $equipment), [
                'property_no' => 'ICT-PROP-TO-UPDATE',
                'property_number' => 'PROP-123-456',
                'equipment_name' => 'Laptop',
                'category' => 'Computer Equipment',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertDontSeeText('Possible duplicate Property Number');
        $this->assertDatabaseHas('equipment', [
            'property_no' => 'ICT-PROP-TO-UPDATE',
            'property_number' => 'PROP-123-456',
        ]);
    }

    public function test_maintenance_filter_shows_only_the_selected_status(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-REPAIR',
            'equipment_name' => 'Repair Laptop',
            'category' => 'Computer Equipment',
            'status' => 'For Repair',
        ]);
        Equipment::create([
            'property_no' => 'ICT-UNSERVICEABLE',
            'property_number' => 'PROP-UNSERVICEABLE',
            'equipment_name' => 'Broken Printer',
            'category' => 'Computer Equipment',
            'status' => 'Unserviceable',
            'recommendation' => 'Replace the imaging unit',
            'action_taken' => 'Service request submitted',
        ]);

        $response = $this->actingAs($user)->get(route('maintenance', ['q' => 'Unserviceable']));

        $response->assertOk();
        $response->assertSeeText('Maintenance & Repairs');
        $response->assertSeeText('OS Property No.');
        $response->assertSeeText('PROP-UNSERVICEABLE');
        $response->assertSeeText('ICT-UNSERVICEABLE');
        $response->assertDontSeeText('ICT-REPAIR');
        $response->assertSee('value="Unserviceable" selected', false);
        $response->assertSee('class="maintenance-table"', false);
        $response->assertDontSee('class="asset-table"', false);
        $response->assertSeeText('Recommendation');
        $response->assertSeeText('Replace the imaging unit');
        $response->assertSeeText('Action Taken');
        $response->assertSeeText('Service request submitted');
        $response->assertDontSeeText('For Desktop/Laptop');
        $response->assertDontSeeText('＋ Add Equipment');
    }

    public function test_dashboard_graph_handles_an_empty_inventory(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('aria-valuenow="0"', false);
        $response->assertSee('style="width: 0%"', false);
    }

    public function test_equipment_validation_errors_are_shown_in_an_alert(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('equipment.store'), []);

        $response->assertOk();
        $response->assertSee('role="alert"', false);
        $response->assertSeeText('The equipment name field is required.');
        $response->assertDontSeeText('The property no field is required.');
        $this->assertDatabaseCount('equipment', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_equipment_update_shows_a_success_alert(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-005',
            'property_number' => 'PROP-005',
            'equipment_name' => 'Monitor',
            'category' => 'Computer',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->put(route('equipment.update', $equipment), [
                'property_no' => 'ICT-005',
                'property_number' => 'PROP-005',
                'equipment_name' => 'Updated Monitor',
                'category' => 'Computer',
                'status' => 'Working',
            ]);

        $response->assertOk();
        $response->assertSeeText('Equipment updated successfully.');
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'property_number' => 'PROP-005',
            'equipment_name' => 'Updated Monitor',
        ]);
        $this->assertSame('Equipment updated', $user->notifications()->firstOrFail()->data['title']);
    }

    public function test_equipment_delete_shows_a_success_alert(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-006',
            'equipment_name' => 'Keyboard',
            'category' => 'Peripheral',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->delete(route('equipment.destroy', $equipment));

        $response->assertOk();
        $response->assertSeeText('Equipment deleted successfully.');
        $this->assertDatabaseMissing('equipment', ['id' => $equipment->id]);
        $this->assertSame('Equipment deleted', $user->notifications()->firstOrFail()->data['title']);
    }

    public function test_inventory_exports_filtered_equipment_in_excel_word_and_pdf(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-101',
            'property_number' => 'PROP-101',
            'equipment_name' => 'Laptop',
            'category' => 'Computer',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-202',
            'equipment_name' => 'Projector',
            'category' => 'Presentation',
            'status' => 'Working',
        ]);

        $excel = $this->actingAs($user)->get(route('equipment.export.excel', ['q' => 'Laptop']));
        $excel->assertOk();
        $excel->assertDownload('equipment-inventory.xlsx');
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $excel->headers->get('content-type'));
        $this->assertSame('PK', substr($excel->getContent(), 0, 2));

        $excelPath = tempnam(sys_get_temp_dir(), 'excel-test');
        file_put_contents($excelPath, $excel->getContent());
        $excelZip = new \ZipArchive;
        $this->assertTrue($excelZip->open($excelPath) === true);
        $excelStyles = $excelZip->getFromName('xl/styles.xml');
        $excelSheet = $excelZip->getFromName('xl/worksheets/sheet1.xml');
        $excelZip->close();
        @unlink($excelPath);
        $this->assertStringContainsString('<alignment horizontal="justify"', $excelStyles);
        $this->assertStringContainsString('s="1"', $excelSheet);
        $this->assertStringContainsString('s="2"', $excelSheet);
        $this->assertStringContainsString('OS Property No.', $excelSheet);
        $this->assertStringContainsString('PROP-101', $excelSheet);
        $this->assertStringContainsString('max="15"', $excelSheet);

        $word = $this->get(route('equipment.export.word', ['q' => 'Laptop']));
        $word->assertOk();
        $word->assertDownload('equipment-inventory.docx');
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $word->headers->get('content-type'));
        $this->assertSame('PK', substr($word->getContent(), 0, 2));

        $wordPath = tempnam(sys_get_temp_dir(), 'word-test');
        file_put_contents($wordPath, $word->getContent());
        $wordZip = new \ZipArchive;
        $this->assertTrue($wordZip->open($wordPath) === true);
        $wordDocument = $wordZip->getFromName('word/document.xml');
        $wordZip->close();
        @unlink($wordPath);
        $this->assertStringContainsString('<w:jc w:val="both"/>', $wordDocument);

        $pdf = $this->get(route('equipment.export.pdf', ['q' => 'Laptop']));
        $pdf->assertOk();
        $pdf->assertDownload('equipment-inventory.pdf');
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertSame('%PDF-', substr($pdf->getContent(), 0, 5));
        $this->assertStringContainsString('] TJ', $pdf->getContent());
    }

    public function test_inventory_displays_model_serial_cartridge_number_and_acquisition_date(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-303',
            'equipment_name' => 'Printer',
            'category' => 'Printer',
            'model' => 'M404DN',
            'serial_no' => 'SN-303',
            'ink_cartridge_no' => 'CF276A',
            'date_acquired' => '2026-01-15',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)->get(route('equipment.index'));

        $response->assertOk();
        $response->assertSeeText('Model');
        $response->assertSeeText('Serial No.');
        $response->assertSeeText('Ink Cartridge No.');
        $response->assertSeeText('Date Acquired');
        $response->assertSeeText('M404DN');
        $response->assertSeeText('SN-303');
        $response->assertSeeText('CF276A');
        $response->assertSeeText('2026-01-15');
    }

    public function test_inventory_displays_asset_directory_details_under_their_grouped_headings(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-DIRECTORY',
            'property_number' => 'PROP-DIRECTORY',
            'equipment_name' => 'Office Laptop',
            'category' => 'Computer Equipment',
            'date_issued_to_bwc' => '2025-02-01',
            'date_acquired' => '2025-01-15',
            'status' => 'Working',
            'remarks' => 'Assigned laptop',
            'recommendation' => 'Replace battery soon',
            'action_taken' => 'Battery replaced',
            'operating_system' => 'Windows 11 Pro',
            'ram' => '16 GB',
            'processor' => 'Intel Core i7',
            'system_type' => '64-bit',
            'storage_capacity' => '512 GB SSD',
            'wireless_lan_mac_address' => '00:1A:2B:3C:4D:5E',
            'antivirus_installed' => 1,
            'ms_office_version' => 'Microsoft 365',
            'ms_office_licensed' => 0,
            'ink_cartridge_no' => 'CF276A',
            'software_inventory_pm_done' => 1,
            'software_inventory_pm_date' => '2025-03-01',
        ]);
        $equipment->forceFill(['created_at' => '2026-03-10 12:00:00'])->save();

        $response = $this->actingAs($user)->get(route('equipment.index'));

        $response->assertOk();
        $response->assertSee('class="asset-card-list"', false);
        $response->assertSee('class="asset-card"', false);
        $response->assertSee('data-asset-details-open', false);
        $response->assertSee('<dialog', false);
        $response->assertSee('aria-haspopup="dialog"', false);
        $response->assertSee('js/asset-details.js', false);
        $response->assertSee('data-confirm-message="Delete this equipment? This action cannot be undone."', false);
        $response->assertSee('data-confirm-dialog', false);
        $response->assertSee('js/confirmations.js', false);
        $response->assertDontSee('class="asset-table"', false);
        foreach ([
            'Note',
            'PAR No. / ICS No.',
            'OS Property No.',
            'Date Issued to BWC',
            'Recommendation',
            'Action',
            'For Desktop/Laptop',
            'Operating System',
            'RAM',
            'Processor',
            'System Type (bit)',
            'Storage Capacity',
            'Wireless LAN MAC Address',
            'Anti-virus Installed',
            'MS Office Version',
            'MS Office Licensed (Yes / No)',
            'Printer Ink',
            'Update Software, Inventory, Preventive Maintenance',
            'Done',
            'Added on ICT Inventory',
        ] as $heading) {
            $response->assertSeeText($heading);
        }
        foreach ([
            'Assigned laptop',
            'ICT-DIRECTORY',
            'PROP-DIRECTORY',
            '2025-02-01',
            'Replace battery soon',
            'Battery replaced',
            'Windows 11 Pro',
            '16 GB',
            'Intel Core i7',
            '64-bit',
            '512 GB SSD',
            '00:1A:2B:3C:4D:5E',
            'Microsoft 365',
            'CF276A',
            '2025-03-01',
            '2026-03-10',
        ] as $value) {
            $response->assertSeeText($value);
        }
        $response->assertSeeText('Yes');
        $response->assertSeeText('No');
    }

    public function test_each_asset_card_targets_its_own_details_dialog(): void
    {
        $user = User::factory()->create();
        $firstEquipment = Equipment::create([
            'property_no' => 'ICT-DIALOG-1',
            'equipment_name' => 'First Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $secondEquipment = Equipment::create([
            'property_no' => 'ICT-DIALOG-2',
            'equipment_name' => 'Second Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)->get(route('equipment.index'));

        $response->assertOk();
        foreach ([$firstEquipment, $secondEquipment] as $equipment) {
            $response->assertSee('aria-controls="asset-detail-dialog-'.$equipment->id.'"', false);
            $response->assertSee('id="asset-detail-dialog-'.$equipment->id.'"', false);
        }
        $this->assertSame(2, substr_count($response->getContent(), 'class="asset-detail-dialog"'));
    }

    public function test_inventory_search_matches_every_equipment_field(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-SEARCH',
            'equipment_name' => 'Printer Searchable',
            'category' => 'Category Searchable',
            'brand' => 'Brand Searchable',
            'model' => 'Model Searchable',
            'serial_no' => 'Serial Searchable',
            'ink_cartridge_no' => 'Cartridge Searchable',
            'assigned_to' => 'Person Searchable',
            'division' => 'Division Searchable',
            'current_user' => 'User Searchable',
            'office' => 'Office Searchable',
            'status' => 'Working',
            'date_acquired' => '2026-03-04',
            'remarks' => 'Remarks Searchable',
        ]);
        $this->actingAs($user);

        foreach ([
            'ICT-SEARCH',
            'Printer Searchable',
            'Category Searchable',
            'Brand Searchable',
            'Model Searchable',
            'Serial Searchable',
            'Cartridge Searchable',
            'Person Searchable',
            'Division Searchable',
            'User Searchable',
            'Office Searchable',
            'Working',
            '2026-03-04',
            'Remarks Searchable',
        ] as $query) {
            $response = $this->get(route('equipment.index', ['q' => $query]));
            $response->assertOk();
            $response->assertSeeText('ICT-SEARCH');
        }
    }

    public function test_inventory_filters_by_category_division_and_equipment_name(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-FILTER-1',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'division' => 'Finance',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-FILTER-2',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'division' => 'ICT',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-FILTER-3',
            'equipment_name' => 'Laser Printer',
            'category' => 'Peripheral Devices',
            'division' => 'Finance',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-FILTER-4',
            'equipment_name' => 'Network Switch',
            'category' => 'Network Equipment',
            'division' => 'ICT',
            'status' => 'Working',
        ]);
        $this->actingAs($user);

        $categoryResponse = $this->get(route('equipment.index', ['category' => 'Computer Equipment']));
        $categoryResponse->assertOk();
        $categoryResponse->assertSeeText('ICT-FILTER-1');
        $categoryResponse->assertSeeText('ICT-FILTER-2');
        $categoryResponse->assertDontSeeText('ICT-FILTER-3');
        $categoryResponse->assertDontSeeText('ICT-FILTER-4');

        $divisionResponse = $this->get(route('equipment.index', ['division' => 'Finance']));
        $divisionResponse->assertOk();
        $divisionResponse->assertSeeText('ICT-FILTER-1');
        $divisionResponse->assertSeeText('ICT-FILTER-3');
        $divisionResponse->assertDontSeeText('ICT-FILTER-2');
        $divisionResponse->assertDontSeeText('ICT-FILTER-4');

        $equipmentResponse = $this->get(route('equipment.index', ['equipment_name' => 'Laptop']));
        $equipmentResponse->assertOk();
        $equipmentResponse->assertSeeText('ICT-FILTER-2');
        $equipmentResponse->assertDontSeeText('ICT-FILTER-1');
        $equipmentResponse->assertDontSeeText('ICT-FILTER-3');
        $equipmentResponse->assertDontSeeText('ICT-FILTER-4');

        $combinedResponse = $this->get(route('equipment.index', [
            'q' => 'ICT-FILTER',
            'category' => 'Computer Equipment',
            'division' => 'Finance',
            'equipment_name' => 'Desktop Computer',
        ]));
        $combinedResponse->assertOk();
        $combinedResponse->assertSeeText('ICT-FILTER-1');
        $combinedResponse->assertDontSeeText('ICT-FILTER-2');
        $combinedResponse->assertDontSeeText('ICT-FILTER-3');
        $combinedResponse->assertDontSeeText('ICT-FILTER-4');
        $combinedResponse->assertSee('value="Computer Equipment" selected', false);
        $combinedResponse->assertSee('value="Finance" selected', false);
        $combinedResponse->assertSee('value="Desktop Computer" selected', false);
        $combinedResponse->assertSee(route('equipment.export.excel', [
            'q' => 'ICT-FILTER',
            'category' => 'Computer Equipment',
            'division' => 'Finance',
            'equipment_name' => 'Desktop Computer',
        ]));
    }

    public function test_inventory_search_finds_equipment_by_operating_system(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-OS-MATCH',
            'equipment_name' => 'Desktop',
            'category' => 'Computer Equipment',
            'operating_system' => 'OS-DIRECTORY-LOOKUP',
            'status' => 'Working',
        ]);
        Equipment::create([
            'property_no' => 'ICT-OS-NOMATCH',
            'equipment_name' => 'Desktop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $response = $this->actingAs($user)->get(route('equipment.index', [
            'q' => 'OS-DIRECTORY-LOOKUP',
        ]));

        $response->assertOk();
        $response->assertSeeText('ICT-OS-MATCH');
        $response->assertDontSeeText('ICT-OS-NOMATCH');
    }

    public function test_undo_reverts_the_latest_equipment_edit_across_the_inventory(): void
    {
        $user = User::factory()->create();
        $firstEquipment = Equipment::create([
            'property_no' => 'ICT-UNDO-1',
            'equipment_name' => 'Original first name',
            'category' => 'Computer',
            'status' => 'Working',
        ]);
        $latestEquipment = Equipment::create([
            'property_no' => 'ICT-UNDO-2',
            'equipment_name' => 'Original latest name',
            'category' => 'Computer',
            'status' => 'Working',
        ]);

        $this->actingAs($user)->put(route('equipment.update', $firstEquipment), [
            'property_no' => 'ICT-UNDO-1',
            'equipment_name' => 'Changed first name',
            'category' => 'Computer',
            'status' => 'Working',
        ]);
        $this->put(route('equipment.update', $latestEquipment), [
            'property_no' => 'ICT-UNDO-2',
            'equipment_name' => 'Changed latest name',
            'category' => 'Computer',
            'status' => 'Working',
        ]);

        $inventory = $this->get(route('equipment.index', ['q' => 'ICT-UNDO-1']));
        $inventory->assertOk();
        $inventory->assertSeeText('Undo latest update');
        $inventory->assertSee('class="undo-update"', false);
        $inventory->assertSee('role="status"', false);
        $inventory->assertSee('data-toast', false);
        $inventory->assertSee('data-toast-autohide="false"', false);

        $this->get(route('equipment.index', ['q' => 'ICT-UNDO-1']))
            ->assertOk()
            ->assertDontSee('class="undo-update"', false);

        $response = $this->post(route('equipment.undo-latest-update'), ['q' => 'ICT-UNDO-1']);

        $response->assertRedirect(route('equipment.index', ['q' => 'ICT-UNDO-1']));
        $response->assertSessionHas('success', 'Latest update to PAR No. / ICS No. ICT-UNDO-2 was undone.');
        $this->assertDatabaseHas('equipment', [
            'id' => $latestEquipment->id,
            'equipment_name' => 'Original latest name',
        ]);
        $this->assertDatabaseHas('equipment', [
            'id' => $firstEquipment->id,
            'equipment_name' => 'Changed first name',
        ]);
        $this->assertDatabaseHas('equipment_update_histories', [
            'equipment_id' => $latestEquipment->id,
        ]);
        $this->assertSame(
            1,
            EquipmentUpdateHistory::query()
                ->where('equipment_id', $latestEquipment->id)
                ->whereNotNull('undone_at')
                ->count()
        );
        $this->assertTrue($user->notifications()->get()->contains(
            fn (DatabaseNotification $notification): bool => $notification->data['title'] === 'Equipment update undone'
        ));
    }

    public function test_undo_reports_an_error_when_no_equipment_update_exists(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('equipment.undo-latest-update'));

        $response->assertRedirect(route('equipment.index'));
        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('equipment_update_histories', 0);
    }

    public function test_an_imported_equipment_edit_can_be_undone(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-IMPORT-UNDO',
            'property_number' => 'PROP-IMPORT-KEEP',
            'equipment_name' => 'Original printer',
            'category' => 'Printer',
            'model' => 'OLD-MODEL',
            'status' => 'Working',
        ]);
        $import = UploadedFile::fake()->createWithContent(
            'equipment.csv',
            "PAR No. / ICS No.,Equipment,Category,Model\nICT-IMPORT-UNDO,Updated printer,Printer,NEW-MODEL"
        );

        $this->actingAs($user)->followingRedirects()->post(route('import.store'), [
            'import_file' => $import,
            'update_existing' => 'on',
        ])->assertSeeText('Import completed successfully.');

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'equipment_name' => 'Updated printer',
            'model' => 'NEW-MODEL',
            'property_no' => 'ICT-IMPORT-UNDO',
            'property_number' => 'PROP-IMPORT-KEEP',
        ]);

        $this->post(route('equipment.undo-latest-update'));

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'equipment_name' => 'Original printer',
            'model' => 'OLD-MODEL',
            'property_no' => 'ICT-IMPORT-UNDO',
            'property_number' => 'PROP-IMPORT-KEEP',
        ]);
    }
}
