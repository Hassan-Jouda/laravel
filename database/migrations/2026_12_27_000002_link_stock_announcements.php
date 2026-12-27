<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('movements', fn (Blueprint $t) => $t->foreignId('announcement_id')->nullable()->constrained('campaign_announcements'));
    }

    public function down(): void
    {
        Schema::table('movements', fn (Blueprint $t) => $t->dropConstrainedForeignId('announcement_id'));
    }
};
