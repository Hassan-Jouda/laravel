<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_exports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('campaign_id')->nullable()->constrained('aid_campaigns');
            $table->foreignId('area_id')->nullable()->constrained();
            $table->string('locale', 2);
            $table->string('state', 16)->default('queued');
            $table->timestamp('expires_at')->index();
            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};
