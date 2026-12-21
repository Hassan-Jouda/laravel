<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('otp_secret')->nullable();
            $t->unsignedBigInteger('otp_step')->nullable();
            $t->string('recovery_hash')->nullable();
            $t->boolean('stock_access')->default(true);
            $t->boolean('insights_access')->default(true);
        });
        Schema::create('login_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->char('device', 64);
            $t->string('platform', 32);
            $t->boolean('unfamiliar');
            $t->timestamp('created_at');
            $t->index(['user_id', 'device']);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['otp_secret', 'otp_step', 'recovery_hash', 'stock_access', 'insights_access']));
        Schema::dropIfExists('login_history');
    }
};
