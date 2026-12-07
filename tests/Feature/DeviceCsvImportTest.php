<?php

namespace Tests\Feature;

use App\Models\{Customer, Device, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeviceCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(string $role = 'clerk'): User
    {
        return User::create([
            'name' => ucfirst($role).' Tester',
            'email' => "{$role}.csv@example.test",
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_staff_can_import_clean_15_row_sample_csv(): void
    {
        $clerk = $this->makeStaff('clerk');$csvContent = file_get_contents(base_path('docs/kim_apple_tech_devices_import.csv'));
        $file = UploadedFile::fake()->createWithContent('kim_apple_tech_devices_import.csv',$csvContent);

        $response = $this->actingAs($clerk)->post('/repair/devices/import', [
            'devices_csv' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Imported 15 devices from CSV.');$response->assertSessionMissing('csv_import_errors');
        $this->assertSame(15, Device::count());$this->assertSame(15, Customer::count());
    }

    public function test_csv_importer_rejects_bad_headers_and_logs_messy_row_errors(): void
    {
        $admin =$this->makeStaff('admin');

        $badHeaderFile = UploadedFile::fake()->createWithContent('bad_headers.csv', "email,brand,model\na@b.test,Apple,iPhone 15\n");
        $this->actingAs($admin)
            ->post('/repair/devices/import', ['devices_csv' => $badHeaderFile])
            ->assertSessionHasErrors('devices_csv');

        $messyCsv = implode("\n", [
            'customer_email,first_name,last_name,contact_number,device_type,brand,model,serial_number',
            'valid.one@example.test,Valid,One,09171234567,Smartphone,Apple,iPhone 15,SER-001',
            'invalid-email,Bad,Email,09171234568,Smartphone,Apple,iPhone 14,SER-002',
            'valid.two@example.test,Bad,Type,09171234569,Microwave,LG,NeoChef,SER-003',
            'valid.three@example.test,Dup,Serial,09171234570,Computer,Dell,XPS 13,SER-001',
        ]);

        $messyFile = UploadedFile::fake()->createWithContent('messy.csv', $messyCsv);$response = $this->actingAs($admin)->post('/repair/devices/import', [
            'devices_csv' => $messyFile,
        ]);

        $response->assertSessionHas('success', 'Imported 1 device from CSV.');
        $response->assertSessionHas('csv_import_errors');$this->assertSame(1, Device::count());
    }

    public function test_customer_cannot_access_csv_import_endpoint(): void
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'cust.csv@example.test',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        Customer::create([
            'user_id' => $user->user_id,
            'first_name' => 'Customer',
            'last_name' => 'User',
            'contact_number' => '09170000001',
        ]);

        $file = UploadedFile::fake()->createWithContent('test.csv', "customer_email,first_name,last_name,contact_number,device_type,brand,model,serial_number\n");
        $this->actingAs($user)
            ->post('/repair/devices/import', ['devices_csv' => $file])
            ->assertForbidden();
    }
}
