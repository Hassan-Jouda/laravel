<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_cards', function (Blueprint $t) {
            $t->foreignId('household_id')->primary()->constrained();
            $t->char('lookup', 64)->unique();
            $t->text('token');
        });
        Schema::create('family_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('origin')->constrained('camps');
            $t->foreignId('destination')->constrained('camps');
            $t->timestamp('created_at');
        });
        Schema::create('camp_plans', function (Blueprint $t) {
            $t->foreignId('camp_id')->primary()->constrained();
            $t->integer('x');
            $t->integer('y');
        });
        Schema::create('shelter_positions', function (Blueprint $t) {
            $t->foreignId('household_id')->primary()->constrained();
            $t->foreignId('camp_id')->constrained();
            $t->string('sector', 20);
            $t->integer('x');
            $t->integer('y');
            $t->unique(['camp_id', 'sector', 'x', 'y']);
        });
        Schema::table('distribution_records', function (Blueprint $t) {
            $t->string('appointment', 5)->nullable();
            $t->string('absence', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('distribution_records', fn (Blueprint $t) => $t->dropColumn(['appointment', 'absence']));
        Schema::dropIfExists('shelter_positions');
        Schema::dropIfExists('camp_plans');
        Schema::dropIfExists('family_moves');
        Schema::dropIfExists('family_cards');
    }
};
