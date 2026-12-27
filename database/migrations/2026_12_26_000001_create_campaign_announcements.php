<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campaign_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('association_id')->constrained();
            $table->foreignId('camp_id')->constrained();
            $table->string('title', 120);
            $table->date('scheduled_on')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_announcements');
    }
};
