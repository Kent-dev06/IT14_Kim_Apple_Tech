<?php

namespace Tests\Feature;

use App\Models\{Appointment, Customer, Device, RepairAssignment, RepairRecord, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TechnicianPortalTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, ?string $specialty = null): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'specialty' => $specialty,
            'is_active' => true,
        ]);
    }

    private function makeRepairTicket(): array
    {
        $customerUser = $this->makeUser('customer', 'owner-'.uniqid().'@example.test');
        $customer = Customer::create([
            'user_id' => $customerUser->user_id,
            'first_name' => 'Jamie',
            'last_name' => 'Customer',
            'contact_number' => '09171234567',
            'address' => 'Davao City',
        ]);
        $device = Device::create([
            'customer_id' => $customer->customer_id,
            'device_type' => 'Laptop',
            'brand' => 'Apple',
            'model' => 'MacBook Air M2',
            'serial_number' => 'SN-'.uniqid(),
        ]);
        $appointment = Appointment::create([
            'customer_id' => $customer->customer_id,
            'device_id' => $device->device_id,
            'preferred_date' => '2026-12-07',
            'preferred_start_time' => '10:00',
            'preferred_end_time' => '11:00',
            'concern' => 'Charging port inspection',
            'status' => 'Confirmed',
        ]);
        $repair = RepairRecord::create([
            'appointment_id' => $appointment->appointment_id,
            'device_id' => $device->device_id,
            'diagnosis' => 'Initial check',
            'repair_status' => 'Received',
            'cost_estimate' => 1500,
        ]);

        return [$customerUser, $device, $appointment, $repair];
    }

    public function test_admin_can_create_technician_account_with_specialty_and_non_admins_are_forbidden(): void
    {
        $admin = $this->makeUser('admin', 'admin-tech@example.test');
        $clerk = $this->makeUser('clerk', 'clerk-tech@example.test');

        $this->actingAs($clerk)->post('/repair/admin/accounts', [
            'name' => 'Unauthorized Tech',
            'email' => 'unauth-tech@example.test',
            'role' => 'technician',
            'specialty' => 'laptop',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        $this->actingAs($admin)->from('/repair/admin')->post('/repair/admin/accounts', [
            'name' => 'Marco Reyes',
            'email' => 'marco@example.test',
            'role' => 'technician',
            'specialty' => 'laptop',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/repair/admin')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'marco@example.test',
            'role' => 'technician',
            'specialty' => 'laptop',
            'is_active' => true,
        ]);

        $tech = User::where('email', 'marco@example.test')->firstOrFail();
        $this->patch('/repair/admin/accounts/'.$tech->user_id.'/toggle')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['user_id' => $tech->user_id, 'is_active' => false]);
        $this->get('/repair/admin')->assertOk()->assertSee('Marco Reyes')->assertSee('Laptop');
    }

    public function test_admin_can_assign_and_unassign_technicians_and_replaces_previous_primary(): void
    {
        $admin = $this->makeUser('admin', 'assign-admin@example.test');
        $clerk = $this->makeUser('clerk', 'assign-clerk@example.test');
        $firstTech = $this->makeUser('technician', 'first-tech@example.test', 'laptop');
        $secondTech = $this->makeUser('technician', 'second-tech@example.test', 'all');
        [, , , $repair] = $this->makeRepairTicket();

        $this->actingAs($clerk)->post('/repair/repairs/'.$repair->repair_id.'/assign', [
            'technician_id' => $firstTech->user_id,
            'role_type' => 'primary',
        ])->assertForbidden();

        $this->actingAs($admin)->from('/repair')->post('/repair/repairs/'.$repair->repair_id.'/assign', [
            'technician_id' => $firstTech->user_id,
            'role_type' => 'primary',
        ])->assertRedirect('/repair')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('repair_assignments', [
            'repair_id' => $repair->repair_id,
            'technician_id' => $firstTech->user_id,
            'role_type' => 'primary',
            'is_active' => true,
        ]);
        $this->assertSame(1, $firstTech->notifications()->count());

        $this->post('/repair/repairs/'.$repair->repair_id.'/assign', [
            'technician_id' => $secondTech->user_id,
            'role_type' => 'primary',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('repair_assignments', [
            'repair_id' => $repair->repair_id,
            'technician_id' => $firstTech->user_id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('repair_assignments', [
            'repair_id' => $repair->repair_id,
            'technician_id' => $secondTech->user_id,
            'role_type' => 'primary',
            'is_active' => true,
        ]);

        $activeAssignment = RepairAssignment::where('repair_id', $repair->repair_id)
            ->where('technician_id', $secondTech->user_id)
            ->where('is_active', true)
            ->firstOrFail();

        $this->delete('/repair/repairs/'.$repair->repair_id.'/assignments/'.$activeAssignment->assignment_id)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('repair_assignments', [
            'assignment_id' => $activeAssignment->assignment_id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('repair_activity_logs', [
            'repair_id' => $repair->repair_id,
            'action' => 'Technician unassigned',
        ]);
    }

    public function test_technician_sees_only_assigned_tickets_and_enforces_valid_status_transitions(): void
    {
        $admin = $this->makeUser('admin', 'wf-admin@example.test');
        $assignedTech = $this->makeUser('technician', 'assigned-tech@example.test', 'laptop');
        $otherTech = $this->makeUser('technician', 'other-tech@example.test', 'mobile_phone');
        [, , , $assignedRepair] = $this->makeRepairTicket();
        [, $unassignedDevice, , $unassignedRepair] = $this->makeRepairTicket();
        $unassignedDevice->update(['model' => 'Secret Unassigned MacBook']);

        RepairAssignment::create([
            'repair_id' => $assignedRepair->repair_id,
            'technician_id' => $assignedTech->user_id,
            'assigned_by' => $admin->user_id,
            'role_type' => 'primary',
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $this->actingAs($assignedTech)->get('/repair')->assertRedirect('/repair/technician');
        $this->get('/repair/technician')->assertOk()
            ->assertSee('MacBook Air M2')
            ->assertDontSee('Secret Unassigned MacBook');

        $this->patch('/repair/technician/repairs/'.$unassignedRepair->repair_id, [
            'repair_status' => 'Diagnosing',
            'diagnosis' => 'Tamper attempt',
        ])->assertForbidden();

        // Technicians cannot mark a ticket directly Completed
        $this->from('/repair/technician')->patch('/repair/technician/repairs/'.$assignedRepair->repair_id, [
            'repair_status' => 'Completed',
            'diagnosis' => 'Done',
        ])->assertSessionHasErrors('repair_status');

        // Valid transition: Received -> Diagnosing -> Ready for Pickup
        $this->from('/repair/technician')->patch('/repair/technician/repairs/'.$assignedRepair->repair_id, [
            'repair_status' => 'Diagnosing',
            'diagnosis' => 'Faulty USB-C controller IC',
            'parts_used' => 'CD3217B12 IC',
            'technician_notes' => 'Micro-soldering complete',
            'cost_estimate' => 3200,
        ])->assertRedirect('/repair/technician')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('repair_records', [
            'repair_id' => $assignedRepair->repair_id,
            'repair_status' => 'Diagnosing',
            'diagnosis' => 'Faulty USB-C controller IC',
            'parts_used' => 'CD3217B12 IC',
        ]);
        $this->assertDatabaseHas('repair_activity_logs', [
            'repair_id' => $assignedRepair->repair_id,
            'user_id' => $assignedTech->user_id,
            'from_status' => 'Received',
            'to_status' => 'Diagnosing',
        ]);

        $this->patch('/repair/technician/repairs/'.$assignedRepair->repair_id, [
            'repair_status' => 'Ready for Pickup',
            'diagnosis' => 'Faulty USB-C controller IC',
            'parts_used' => 'CD3217B12 IC',
            'technician_notes' => 'Passed 2-hour load test',
            'cost_estimate' => 3200,
        ])->assertSessionHasNoErrors();

        // Once Ready for Pickup, technician cannot move status backwards
        $this->from('/repair/technician')->patch('/repair/technician/repairs/'.$assignedRepair->repair_id, [
            'repair_status' => 'In Repair',
            'diagnosis' => 'Reopen attempt',
        ])->assertSessionHasErrors('repair_status');

        $this->actingAs($otherTech)->get('/repair/technician')->assertOk()->assertDontSee('MacBook Air M2');
    }

    public function test_clerk_or_admin_can_confirm_final_cost_and_locks_technician_estimate(): void
    {
        $admin = $this->makeUser('admin', 'cost-admin@example.test');
        $clerk = $this->makeUser('clerk', 'cost-clerk@example.test');
        $tech = $this->makeUser('technician', 'cost-tech@example.test', 'all');
        [$customerUser, , , $repair] = $this->makeRepairTicket();

        RepairAssignment::create([
            'repair_id' => $repair->repair_id,
            'technician_id' => $tech->user_id,
            'assigned_by' => $admin->user_id,
            'role_type' => 'primary',
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $this->actingAs($customerUser)->patch('/repair/repairs/'.$repair->repair_id.'/confirm-cost', [
            'final_cost' => 2800,
        ])->assertForbidden();

        $this->actingAs($tech)->patch('/repair/repairs/'.$repair->repair_id.'/confirm-cost', [
            'final_cost' => 2800,
        ])->assertForbidden();

        $this->actingAs($clerk)->from('/repair')->patch('/repair/repairs/'.$repair->repair_id.'/confirm-cost', [
            'final_cost' => 2800,
        ])->assertRedirect('/repair')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('repair_records', [
            'repair_id' => $repair->repair_id,
            'final_cost' => 2800,
            'cost_confirmed_by' => $clerk->user_id,
        ]);

        $this->actingAs($tech)->from('/repair/technician')->patch('/repair/technician/repairs/'.$repair->repair_id, [
            'repair_status' => 'Diagnosing',
            'diagnosis' => 'Updated diagnosis',
            'cost_estimate' => 5000,
        ])->assertSessionHasErrors('cost_estimate');
        $this->actingAs($customerUser)->get("/repair")->assertOk()->assertSee("Technician User")->assertSee("2,800.00")->assertSee("Confirmed");
    }
}
