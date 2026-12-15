<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('registration_number', 80)->unique();
            $table->text('office_address');
            $table->string('status', 16)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('association_id')->nullable()->index()->constrained();
            $table->boolean('must_change_password')->default(false);
        });

        Schema::create('association_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('association_id')->constrained();
            $table->foreignId('camp_id')->constrained();
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('aid_name', 140);
            $table->unsignedInteger('quantity');
            $table->string('unit', 40);
            $table->unsignedInteger('households_reached')->nullable();
            $table->dateTime('delivered_at');
            $table->string('details', 500)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['camp_id', 'delivered_at']);
        });

        DB::table('roles')->insertOrIgnore([
            ['code' => 'association_manager', 'title_ar' => 'مدير الجمعية', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'association_staff', 'title_ar' => 'موظف الجمعية', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('association_deliveries');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('association_id');
            $table->dropColumn('must_change_password');
        });
        Schema::dropIfExists('associations');
    }
};
