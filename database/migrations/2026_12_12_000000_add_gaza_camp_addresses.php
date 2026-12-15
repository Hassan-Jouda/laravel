<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['شمال غزة', 'غزة', 'النصيرات', 'دير البلح', 'المغازي', 'البريج', 'خان يونس', 'رفح'] as $locality) {
            if (! DB::table('areas')->where('name', $locality)->exists()) {
                DB::table('areas')->insert([
                    'name' => $locality,
                    'area_type' => 'locality',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (['camp_registration_requests', 'camps'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->text('street')->nullable());
        }
    }

    public function down(): void
    {
        // Area IDs may be in use by registration requests or camps.
        foreach (['camp_registration_requests', 'camps'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn('street'));
        }
    }
};
