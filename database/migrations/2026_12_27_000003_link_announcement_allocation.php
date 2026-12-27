<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('campaign_announcements', fn (Blueprint $t) => $t->foreignId('allocation_id')->nullable()->unique()->constrained('camp_allocations'));
    }

    public function down(): void
    {
        Schema::table('campaign_announcements', fn (Blueprint $t) => $t->dropConstrainedForeignId('allocation_id'));
    }
};
