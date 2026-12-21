<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_needs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('camp_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('item', 100);
            $t->string('unit', 32);
            $t->unsignedInteger('quantity');
            $t->date('due');
            $t->boolean('urgent');
            $t->timestamps();
            $t->index(['camp_id', 'due']);
        });
        Schema::create('pledges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('need_id')->constrained('field_needs');
            $t->foreignId('association_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('received')->default(0);
            $t->boolean('closed')->default(false);
            $t->timestamps();
            $t->index(['need_id', 'closed']);
        });
        Schema::table('association_deliveries', fn (Blueprint $t) => $t->foreignId('pledge_id')->nullable()->constrained('pledges'));
    }

    public function down(): void
    {
        Schema::table('association_deliveries', fn (Blueprint $t) => $t->dropConstrainedForeignId('pledge_id'));
        Schema::dropIfExists('pledges');
        Schema::dropIfExists('field_needs');
    }
};
