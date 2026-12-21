<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulletins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('audience', 32);
            $t->text('body');
            $t->timestamp('created_at');
        });
        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->text('body');
            $t->text('answer')->nullable();
            $t->string('state', 16)->default('open');
            $t->unsignedTinyInteger('rating')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'id']);
        });
        Schema::create('pinned_contacts', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained();
            $t->foreignId('contact')->constrained('users');
            $t->primary(['user_id', 'contact']);
        });
        Schema::create('account_options', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained();
            $t->boolean('notify')->default(false);
            $t->unsignedBigInteger('seen')->default(0);
            $t->text('settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_options');
        Schema::dropIfExists('pinned_contacts');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('bulletins');
    }
};
