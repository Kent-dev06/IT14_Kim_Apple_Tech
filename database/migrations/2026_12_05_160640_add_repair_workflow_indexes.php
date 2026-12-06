<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->index('customer_id', 'devices_customer_id_index');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['customer_id', 'status'], 'appointments_customer_status_index');
            $table->index(['status', 'confirmed_date'], 'appointments_status_confirmed_date_index');
            $table->index('device_id', 'appointments_device_id_index');
        });

        Schema::table('repair_records', function (Blueprint $table) {
            $table->index(['repair_status', 'date_completed'], 'repair_records_status_completed_index');
            $table->index('device_id', 'repair_records_device_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('repair_records', function (Blueprint $table) {
            $table->dropIndex('repair_records_status_completed_index');
            $table->dropIndex('repair_records_device_id_index');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_customer_status_index');
            $table->dropIndex('appointments_status_confirmed_date_index');
            $table->dropIndex('appointments_device_id_index');
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->dropIndex('devices_customer_id_index');
        });
    }
};
