<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE "users" DROP CONSTRAINT IF EXISTS "users_role_check"');
        }

        Schema::table('users', function (Blueprint $table) use ($driver) {
            if ($driver === 'mysql') {
                $table->enum('role', ['customer', 'clerk', 'technician', 'admin'])->default('customer')->change();
            } else {
                $table->string('role', 30)->default('customer')->change();
            }

            if (! Schema::hasColumn('users', 'specialty')) {
                $table->string('specialty', 30)->nullable()->after('role');
            }
        });

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE "users" ADD CONSTRAINT "users_role_check" CHECK ("role" IN (\'customer\', \'clerk\', \'technician\', \'admin\'))');
            DB::statement('ALTER TABLE "repair_records" DROP CONSTRAINT IF EXISTS "repair_records_repair_status_check"');
        }

        Schema::table('repair_records', function (Blueprint $table) use ($driver) {
            $statuses = [
                'Pending',
                'Received',
                'Diagnosing',
                'Awaiting Customer Approval',
                'Pending Parts',
                'In Repair',
                'Ready for Pickup',
                'Completed',
            ];

            if ($driver === 'mysql') {
                $table->enum('repair_status', $statuses)->default('Pending')->change();
            } else {
                $table->string('repair_status', 40)->default('Pending')->change();
            }

            $table->decimal('final_cost', 10, 2)->nullable()->after('cost_estimate');
            $table->foreignId('cost_confirmed_by')->nullable()->after('final_cost')->constrained('users', 'user_id')->nullOnDelete();
            $table->timestamp('cost_confirmed_at')->nullable()->after('cost_confirmed_by');
        });

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE "repair_records" ADD CONSTRAINT "repair_records_repair_status_check" CHECK ("repair_status" IN (\'Pending\', \'Received\', \'Diagnosing\', \'Awaiting Customer Approval\', \'Pending Parts\', \'In Repair\', \'Ready for Pickup\', \'Completed\'))');
        }

        Schema::create('repair_assignments', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->foreignId('repair_id')->constrained('repair_records', 'repair_id')->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('role_type', 20)->default('primary');
            $table->boolean('is_active')->default(true);
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->timestamps();

            $table->index(['technician_id', 'is_active']);
            $table->index(['repair_id', 'is_active']);
        });

        Schema::create('repair_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained('repair_records', 'repair_id')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('action', 60);
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['repair_id', 'created_at']);
        });
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        Schema::dropIfExists('repair_activity_logs');
        Schema::dropIfExists('repair_assignments');

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE "repair_records" DROP CONSTRAINT IF EXISTS "repair_records_repair_status_check"');
        }

        DB::table('repair_records')
            ->whereIn('repair_status', ['Awaiting Customer Approval', 'Pending Parts'])
            ->update(['repair_status' => 'Diagnosing']);

        Schema::table('repair_records', function (Blueprint $table) use ($driver) {
            $table->dropConstrainedForeignId('cost_confirmed_by');
            $table->dropColumn(['final_cost', 'cost_confirmed_at']);

            if ($driver === 'mysql') {
                $table->enum('repair_status', ['Pending', 'Received', 'Diagnosing', 'In Repair', 'Ready for Pickup', 'Completed'])
                    ->default('Pending')
                    ->change();
            } else {
                $table->string('repair_status', 40)->default('Pending')->change();
            }
        });

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE "repair_records" ADD CONSTRAINT "repair_records_repair_status_check" CHECK ("repair_status" IN (\'Pending\', \'Received\', \'Diagnosing\', \'In Repair\', \'Ready for Pickup\', \'Completed\'))');
            DB::statement('ALTER TABLE "users" DROP CONSTRAINT IF EXISTS "users_role_check"');
        }

        DB::table('users')->where('role', 'technician')->update(['role' => 'clerk']);

        Schema::table('users', function (Blueprint $table) use ($driver) {
            if (Schema::hasColumn('users', 'specialty')) {
                $table->dropColumn('specialty');
            }

            if ($driver === 'mysql') {
                $table->enum('role', ['customer', 'clerk', 'admin'])->default('customer')->change();
            } else {
                $table->string('role', 30)->default('customer')->change();
            }
        });

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE "users" ADD CONSTRAINT "users_role_check" CHECK ("role" IN (\'customer\', \'clerk\', \'admin\'))');
        }
    }
};
