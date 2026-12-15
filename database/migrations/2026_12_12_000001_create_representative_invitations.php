<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('camp_registration_requests', fn (Blueprint $table) => $table->text('applicant_email')->nullable());
        Schema::create('representative_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->unique()->constrained();
            $table->foreignId('issued_by')->constrained('users');
            $table->text('email');
            $table->string('token_hash', 64)->unique();
            $table->string('assignment_type', 12);
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('representative_invitations');
        Schema::table('camp_registration_requests', fn (Blueprint $table) => $table->dropColumn('applicant_email'));
    }
};
