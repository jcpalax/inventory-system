<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\PreventiveMaintenanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreventiveMaintenanceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_checklist_modal_accepts_dynamic_items_and_returns_json(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PM-MODAL',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);

        $index = $this->actingAs($user)->get(route('preventive-maintenance.index', 'desktop'));
        $index->assertOk();
        $index->assertSee('data-modal-url="'.route('preventive-maintenance.create', 'desktop').'"', false);
        $index->assertSeeText('＋ New Checklist');

        $checklist = [];
        foreach ([
            'monitor', 'keyboard', 'mouse', 'casing_vents', 'power_cables', 'network_devices',
            'avr_ups_battery', 'ports', 'boot_performance', 'cpu_memory', 'disk_health',
            'os_updates', 'drivers', 'applications', 'antivirus', 'firewall', 'backup',
        ] as $task) {
            $checklist[$task] = ['performed' => 'yes', 'condition' => 'Good'];
        }

        $response = $this->actingAs($user)->postJson(route('preventive-maintenance.store', 'desktop'), [
            'equipment_id' => $equipment->id,
            'checklist' => $checklist,
            'custom_checklist_items' => [[
                'label' => 'Clean cooling fan',
                'performed' => 'yes',
                'condition' => 'No dust',
            ]],
            'equipment_status' => 'Working',
            'date_conducted' => '2026-12-21',
            'is_under_warranty' => '0',
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Preventive maintenance checklist saved.',
        ]);
        $record = PreventiveMaintenanceRecord::query()->firstOrFail();
        $this->assertSame('Clean cooling fan', $record->checklist['custom_1']['label']);
        $this->assertSame('yes', $record->checklist['custom_1']['performed']);
    }

    public function test_sidebar_links_to_each_equipment_checklist(): void
    {
        $user = User::factory()->create();
        Equipment::create([
            'property_no' => 'ICT-PM-NAV',
            'property_number' => 'PROP-PM-NAV',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $this->actingAs($user);

        foreach ([
            'desktop' => 'Monitor',
            'printer-scanner' => 'Power & Startup',
            'laptop' => 'Touchpad',
        ] as $type => $firstChecklistItem) {
            $index = $this->get(route('preventive-maintenance.index', $type));
            $index->assertOk();
            $index->assertSeeText(config("preventive_maintenance.{$type}.label"));
            $index->assertSee(route('preventive-maintenance.create', $type), false);
            $index->assertSee('<details class="sidebar-dropdown" open>', false);

            $create = $this->get(route('preventive-maintenance.create', $type));
            $create->assertOk();
            $create->assertSeeText($firstChecklistItem);
            $create->assertSee('data-property-number="PROP-PM-NAV"', false);
            $create->assertSee('data-par-ics-number="ICT-PM-NAV"', false);
            $create->assertSeeText('OS Property No.');
            $create->assertSeeText('PAR No. / ICS No.');
            $create->assertSee('js/preventive-maintenance-form.js', false);
        }

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertSeeText('Preventive Maintenance');
        $dashboard->assertSee('<details class="sidebar-dropdown"', false);
        $dashboard->assertDontSee('<details class="sidebar-dropdown" open', false);
        $dashboard->assertSee(route('preventive-maintenance.index', 'desktop'), false);
        $dashboard->assertSee(route('preventive-maintenance.index', 'printer-scanner'), false);
        $dashboard->assertSee(route('preventive-maintenance.index', 'laptop'), false);
    }

    public function test_desktop_checklist_saves_against_an_existing_equipment_record(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PM-001',
            'property_number' => 'PROP-PM-001',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'brand' => 'Dell',
            'model' => 'OptiPlex',
            'serial_no' => 'SERIAL-001',
            'assigned_to' => 'Alex Officer',
            'division' => 'Finance',
            'current_user' => 'Jordan User',
            'date_acquired' => '2024-01-15',
            'status' => 'Working',
        ]);
        $form = $this->actingAs($user)->get(route('preventive-maintenance.create', 'desktop'));
        $form->assertSee('data-property-number="PROP-PM-001"', false);
        $form->assertSee('data-par-ics-number="ICT-PM-001"', false);
        $checklist = [];
        foreach ([
            'monitor', 'keyboard', 'mouse', 'casing_vents', 'power_cables', 'network_devices',
            'avr_ups_battery', 'ports', 'boot_performance', 'cpu_memory', 'disk_health',
            'os_updates', 'drivers', 'applications', 'antivirus', 'firewall', 'backup',
        ] as $task) {
            $checklist[$task] = ['performed' => 'yes', 'condition' => 'Good'];
        }

        $response = $this->actingAs($user)->post(route('preventive-maintenance.store', 'desktop'), [
            'equipment_id' => $equipment->id,
            'mr_to' => 'Taylor Technician',
            'checklist' => $checklist,
            'diagnosis' => 'No issues found.',
            'action_recommendation' => 'Continue regular maintenance.',
            'equipment_status' => 'Working',
            'date_conducted' => '2026-12-14',
            'is_under_warranty' => '1',
            'warranty_expiry' => '2027-01-15',
        ]);

        $record = PreventiveMaintenanceRecord::query()->firstOrFail();
        $response->assertRedirect(route('preventive-maintenance.show', ['desktop', $record]));
        $response->assertSessionHas('success', 'Preventive maintenance checklist saved.');
        $this->assertSame($equipment->id, $record->equipment_id);
        $this->assertSame('desktop', $record->equipment_type);
        $this->assertSame('Taylor Technician', $record->mr_to);
        $this->assertSame('Good', $record->checklist['monitor']['condition']);
        $this->assertTrue($record->is_under_warranty);
        $this->assertSame('2027-01-15', $record->warranty_expiry->format('Y-m-d'));
        $this->assertSame(
            'Preventive maintenance saved',
            $user->notifications()->firstOrFail()->data['title']
        );
        $this->assertStringContainsString(
            'OS Property No.: PROP-PM-001; PAR No. / ICS No.: ICT-PM-001',
            $user->notifications()->firstOrFail()->data['message']
        );
        $this->assertDatabaseHas('preventive_maintenance_records', [
            'id' => $record->id,
            'equipment_id' => $equipment->id,
            'equipment_type' => 'desktop',
        ]);

        $show = $this->get(route('preventive-maintenance.show', ['desktop', $record]));
        $show->assertOk();
        $show->assertSeeText('OS Property No.');
        $show->assertSeeText('PROP-PM-001');
        $show->assertSeeText('PAR No. / ICS No.');
        $show->assertSeeText('ICT-PM-001');
        $show->assertSeeText('Finance');
        $show->assertSeeText('Alex Officer');
        $show->assertSeeText('Jordan User');
        $show->assertSeeText('No issues found.');

        $index = $this->get(route('preventive-maintenance.index', 'desktop'));
        $index->assertOk();
        $index->assertSeeText('OS Property No.');
        $index->assertSeeText('PROP-PM-001');
        $index->assertSeeText('PAR No. / ICS No.');
        $index->assertSeeText('ICT-PM-001');
        $show->assertSeeText('Good');
    }

    public function test_checklist_cannot_be_saved_when_an_inspection_item_is_missing(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PM-002',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $checklist = [];
        foreach ([
            'monitor', 'keyboard', 'mouse', 'casing_vents', 'power_cables', 'network_devices',
            'avr_ups_battery', 'ports', 'boot_performance', 'cpu_memory', 'disk_health',
            'os_updates', 'drivers', 'applications', 'antivirus', 'firewall',
        ] as $task) {
            $checklist[$task] = ['performed' => 'yes', 'condition' => 'Good'];
        }

        $response = $this->actingAs($user)->post(route('preventive-maintenance.store', 'desktop'), [
            'equipment_id' => $equipment->id,
            'checklist' => $checklist,
            'equipment_status' => 'Working',
            'date_conducted' => '2026-12-14',
            'is_under_warranty' => '0',
        ]);

        $response->assertSessionHasErrors('checklist.backup.performed');
        $this->assertDatabaseCount('preventive_maintenance_records', 0);
    }

    public function test_warranty_expiry_is_required_when_equipment_is_under_warranty(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PM-003',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $checklist = [];
        foreach ([
            'monitor', 'keyboard', 'mouse', 'casing_vents', 'power_cables', 'network_devices',
            'avr_ups_battery', 'ports', 'boot_performance', 'cpu_memory', 'disk_health',
            'os_updates', 'drivers', 'applications', 'antivirus', 'firewall', 'backup',
        ] as $task) {
            $checklist[$task] = ['performed' => 'no', 'condition' => 'Needs attention'];
        }

        $response = $this->actingAs($user)->post(route('preventive-maintenance.store', 'desktop'), [
            'equipment_id' => $equipment->id,
            'checklist' => $checklist,
            'equipment_status' => 'For Repair',
            'date_conducted' => '2026-12-14',
            'is_under_warranty' => '1',
        ]);

        $response->assertSessionHasErrors('warranty_expiry');
        $this->assertDatabaseCount('preventive_maintenance_records', 0);
    }

    public function test_preventive_maintenance_record_cannot_be_viewed_under_a_different_type(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PM-004',
            'equipment_name' => 'Laptop',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $record = PreventiveMaintenanceRecord::create([
            'equipment_id' => $equipment->id,
            'equipment_type' => 'laptop',
            'checklist' => [],
            'equipment_status' => 'Working',
            'date_conducted' => '2026-12-14',
            'is_under_warranty' => false,
        ]);

        $response = $this->actingAs($user)->get(route('preventive-maintenance.show', ['desktop', $record]));

        $response->assertNotFound();
    }

    public function test_preventive_maintenance_checklist_can_be_edited_and_deleted(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::create([
            'property_no' => 'ICT-PM-EDIT',
            'property_number' => 'PROP-PM-EDIT',
            'equipment_name' => 'Desktop Computer',
            'category' => 'Computer Equipment',
            'status' => 'Working',
        ]);
        $checklist = [];
        foreach ([
            'monitor', 'keyboard', 'mouse', 'casing_vents', 'power_cables', 'network_devices',
            'avr_ups_battery', 'ports', 'boot_performance', 'cpu_memory', 'disk_health',
            'os_updates', 'drivers', 'applications', 'antivirus', 'firewall', 'backup',
        ] as $task) {
            $checklist[$task] = ['performed' => 'yes', 'condition' => 'Good'];
        }
        $record = PreventiveMaintenanceRecord::create([
            'equipment_id' => $equipment->id,
            'equipment_type' => 'desktop',
            'mr_to' => 'Old Technician',
            'checklist' => $checklist,
            'diagnosis' => 'Old diagnosis',
            'action_recommendation' => 'Old recommendation',
            'equipment_status' => 'Working',
            'date_conducted' => '2026-12-14',
            'is_under_warranty' => false,
        ]);

        $edit = $this->actingAs($user)->get(route('preventive-maintenance.edit', ['desktop', $record]));

        $edit->assertOk();
        $edit->assertSee('value="Old Technician"', false);
        $edit->assertSeeText('Edit Desktop Checklist');
        $edit->assertSee(route('preventive-maintenance.update', ['desktop', $record]), false);

        $updatedChecklist = $checklist;
        $updatedChecklist['monitor'] = ['performed' => 'no', 'condition' => 'Needs replacement'];

        $update = $this->actingAs($user)->put(route('preventive-maintenance.update', ['desktop', $record]), [
            'equipment_id' => $equipment->id,
            'mr_to' => 'Updated Technician',
            'checklist' => $updatedChecklist,
            'diagnosis' => 'Updated diagnosis',
            'action_recommendation' => 'Replace monitor',
            'equipment_status' => 'For Repair',
            'date_conducted' => '2026-12-15',
            'is_under_warranty' => '1',
            'warranty_expiry' => '2027-12-15',
        ]);

        $update->assertRedirect(route('preventive-maintenance.show', ['desktop', $record]));
        $update->assertSessionHas('success', 'Preventive maintenance checklist updated.');
        $record->refresh();
        $this->assertSame('Updated Technician', $record->mr_to);
        $this->assertSame('For Repair', $record->equipment_status);
        $this->assertSame('Needs replacement', $record->checklist['monitor']['condition']);
        $this->assertSame('2026-12-15', $record->date_conducted->format('Y-m-d'));

        $index = $this->actingAs($user)->get(route('preventive-maintenance.index', 'desktop'));
        $index->assertOk();
        $index->assertSee(route('preventive-maintenance.edit', ['desktop', $record]), false);
        $index->assertSee(route('preventive-maintenance.destroy', ['desktop', $record]), false);
        $index->assertSee('data-confirm-title="Delete checklist?"', false);
        $index->assertSee('data-confirm-message="Delete this preventive maintenance checklist? This action cannot be undone."', false);

        $delete = $this->actingAs($user)->delete(route('preventive-maintenance.destroy', ['desktop', $record]));

        $delete->assertRedirect(route('preventive-maintenance.index', 'desktop'));
        $delete->assertSessionHas('success', 'Preventive maintenance checklist deleted.');
        $this->assertDatabaseMissing('preventive_maintenance_records', ['id' => $record->id]);
    }
}
