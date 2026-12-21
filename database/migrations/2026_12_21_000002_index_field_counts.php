<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->index(['person_status', 'deleted_at', 'household_id'], 'persons_active_household');
            $table->index(['name_lookup', 'person_status', 'deleted_at'], 'persons_head_lookup');
        });
        Schema::table('persons', fn (Blueprint $table) => $table->dropIndex(['name_lookup']));
        Schema::table('distribution_records', fn (Blueprint $table) => $table->index(['status', 'household_id'], 'receipts_status_household'));
        Schema::table('distribution_records', fn (Blueprint $table) => $table->dropIndex(['status']));
        Schema::table('persons', fn (Blueprint $table) => $table->dropIndex(['person_status']));
        Schema::table('households', function (Blueprint $table) {
            $table->index(['camp_id', 'deleted_at', 'id', 'verification_status'], 'households_camp_live_status');
            $table->index(['verification_status', 'deleted_at', 'camp_id'], 'households_verified_camp');
        });
        Schema::table('households', fn (Blueprint $table) => $table->dropIndex(['verification_status']));
    }

    public function down(): void
    {
        Schema::table('households', fn (Blueprint $table) => $table->index('verification_status'));
        Schema::table('households', fn (Blueprint $table) => $table->dropIndex('households_verified_camp'));
        Schema::table('distribution_records', fn (Blueprint $table) => $table->index('status'));
        Schema::table('distribution_records', fn (Blueprint $table) => $table->dropIndex('receipts_status_household'));
        Schema::table('persons', fn (Blueprint $table) => $table->index('name_lookup'));
        Schema::table('persons', fn (Blueprint $table) => $table->dropIndex('persons_head_lookup'));
        Schema::table('households', fn (Blueprint $table) => $table->dropIndex('households_camp_live_status'));
        Schema::table('persons', fn (Blueprint $table) => $table->index('person_status'));
        Schema::table('persons', fn (Blueprint $table) => $table->dropIndex('persons_active_household'));
    }
};
