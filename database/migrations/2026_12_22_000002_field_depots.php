<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('association_id')->nullable()->constrained();
            $t->string('name', 100);
        });
        Schema::create('lots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('depot_id')->constrained();
            $t->string('item', 100);
            $t->string('unit', 32);
            $t->date('expires')->nullable();
            $t->unsignedInteger('balance');
            $t->index(['depot_id', 'expires']);
        });
        Schema::create('movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->constrained();
            $t->foreignId('to_lot')->nullable()->constrained('lots');
            $t->foreignId('campaign_id')->nullable()->constrained('aid_campaigns');
            $t->foreignId('user_id')->constrained();
            $t->string('kind', 16);
            $t->integer('delta');
            $t->unsignedInteger('balance');
            $t->timestamp('created_at');
            $t->char('operation', 64)->unique();
            $t->char('digest', 64);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movements');
        Schema::dropIfExists('lots');
        Schema::dropIfExists('depots');
    }
};
