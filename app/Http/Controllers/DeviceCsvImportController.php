<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportDevicesCsvRequest;
use App\Models\{ActivityLog, Customer, Device, User};
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\{Auth, DB, Hash, Validator};

class DeviceCsvImportController extends Controller
{
    private const EXPECTED_HEADERS = [
        'customer_email',
        'first_name',
        'last_name',
        'contact_number',
        'device_type',
        'brand',
        'model',
        'serial_number',
    ];

    public function __invoke(ImportDevicesCsvRequest $request): RedirectResponse
    {
        $handle = fopen($request->file('devices_csv')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['devices_csv' => 'Unable to read the uploaded CSV file.']);
        }

        $rawHeaders = fgetcsv($handle);
        if (! is_array($rawHeaders) \vert{}\vert{}$rawHeaders === []) {
            fclose($handle);

            return back()->withErrors(['devices_csv' => 'The uploaded CSV file is empty.']);
        }

        $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$rawHeaders[0]);
        $headers = array_map(static fn ($h) => strtolower(trim((string) $h)),$rawHeaders);

        if ($headers !== self::EXPECTED_HEADERS) {
            fclose($handle);

            return back()->withErrors([
                'devices_csv' => 'Invalid CSV headers. Expected: '.implode(', ', self::EXPECTED_HEADERS),
            ]);
        }

        $imported = 0;
        $rowErrors = [];
        $seenSerials = [];$lineNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {$lineNumber++;

            if ($row === [null] \vert{}\vert{} count(array_filter($row, static fn ($v) => trim((string)$v) !== '')) === 0) {
                continue;
            }

            if (count($row) !== count(self::EXPECTED_HEADERS)) {$rowErrors[] = "Row {$lineNumber}: Expected 8 columns, got ".count($row).'.';
                continue;
            }

            $data = array_combine(self::EXPECTED_HEADERS, array_map(static fn ($v) => trim((string) $v),$row));

            $validator = Validator::make($data, [
                'customer_email' => ['required', 'email:rfc', 'max:255'],
                'first_name' => ['required', 'string', 'max:50'],
                'last_name' => ['required', 'string', 'max:50'],
                'contact_number' => ['required', 'regex:/^09\d{9}$/'],
                'device_type' => ['required', 'in:Smartphone,Computer'],
                'brand' => ['required', 'string', 'max:100'],
                'model' => ['required', 'string', 'max:100'],
                'serial_number' => ['nullable', 'string', 'max:100'],
            ]);

            if ($validator->fails()) {$rowErrors[] = "Row {$lineNumber}: ".implode(' ', $validator->errors()->all());
                continue;
            }

            $serial = $data['serial_number'] !== '' ?$data['serial_number'] : null;
            if ($serial !== null) {
                $serialKey = strtolower($serial);
                if (isset($seenSerials[$serialKey]) \vert{}\vert{} Device::where('serial_number',$serial)->exists()) {
                    $rowErrors[] = "Row {$lineNumber}: Duplicate serial number \"{$serial}\".";
                    continue;
                }
                $seenSerials[$serialKey] = true;
            }

            $existingUser = User::where('email',$data['customer_email'])->first();
            if ($existingUser && $existingUser->role !== 'customer') {$rowErrors[] = "Row {$lineNumber}: Email {$data['customer_email']} belongs to a non-customer staff account.";
                continue;
            }

            DB::transaction(function () use ($data, $existingUser,$serial): void {
                $user =$existingUser ?? User::create([
                    'name' => trim($data['first_name'].' '.$data['last_name']),
                    'email' => $data['customer_email'],
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'is_active' => true,
                ]);

                $customer =$user->customer ?? Customer::create([
                    'user_id' => $user->user_id,
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'contact_number' => $data['contact_number'],
                ]);

                $customer->devices()->create([
                    'device_type' => $data['device_type'],
                    'brand' => $data['brand'],
                    'model' => $data['model'],
                    'serial_number' => $serial,
                ]);
            });

            $imported++;
        }

        fclose($handle);

        if ($imported > 0) {
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => "Imported {$imported} ".($imported === 1 ? 'device' : 'devices').' via CSV',
                'model' => 'Device',
            ]);
        }

        $redirect = back();
        if ($imported > 0) {$redirect->with('success', "Imported {$imported} ".($imported === 1 ? 'device' : 'devices').' from CSV.');
        } elseif ($rowErrors !== []) {$redirect->with('error', 'No devices were imported. Review the row errors below.');
        }

        if ($rowErrors !== []) {
            $redirect->with('csv_import_errors',$rowErrors);
        }

        return $redirect;
    }
}
