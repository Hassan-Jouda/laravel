<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('depots', fn (Blueprint $t) => $t->foreignId('camp_id')->nullable()->constrained());
        Schema::table('lots', fn (Blueprint $t) => $t->unsignedInteger('alert_at')->nullable());
        Schema::table('movements', fn (Blueprint $t) => $t->foreignId('allocation_id')->nullable()->constrained('camp_allocations'));
    }

    public function down(): void
    {
        Schema::table('movements', fn (Blueprint $t) => $t->dropConstrainedForeignId('allocation_id'));
        Schema::table('lots', fn (Blueprint $t) => $t->dropColumn('alert_at'));
        Schema::table('depots', fn (Blueprint $t) => $t->dropConstrainedForeignId('camp_id'));
    }
};
