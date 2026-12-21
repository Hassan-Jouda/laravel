<?php

use App\Support\RegistryLookup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->text('bio')->nullable();
            $table->string('job_title', 90)->nullable();
        });
        DB::table('roles')->insert(['code' => 'support', 'title_ar' => 'الدعم الفني', 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users');
            $table->foreignId('recipient_id')->constrained('users');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['sender_id', 'recipient_id', 'id']);
            $table->index(['recipient_id', 'read_at', 'sender_id']);
        });

        Schema::table('households', function (Blueprint $table) {
            $table->string('urgent_need', 20)->nullable();
            $table->index(['camp_id', 'urgent_need']);
            $table->char('identity_lookup', 64)->nullable()->index();
            $table->char('name_lookup', 64)->nullable()->index();
        });
        Schema::table('persons', function (Blueprint $table) {
            $table->char('name_lookup', 64)->nullable()->index();
        });
        foreach (['households' => 'reference_name', 'persons' => 'full_name'] as $table => $column) {
            DB::table($table)->select(['id', $column])
                ->when($table === 'persons', fn ($q) => $q->where('is_household_head', true))
                ->chunkById(200, function ($rows) use ($table, $column) {
                    foreach ($rows as $row) {
                        DB::table($table)->where('id', $row->id)->update([
                            'name_lookup' => RegistryLookup::name(Crypt::decryptString($row->$column)),
                        ]);
                    }
                });
        }
    }

    public function down(): void
    {
        $support = DB::table('roles')->where('code', 'support')->value('id');
        if (DB::table('users')->where('role_id', $support)->exists()) {
            throw new RuntimeException('Reassign support accounts before rollback.');
        }
        Schema::dropIfExists('messages');
        DB::table('roles')->where('code', 'support')->delete();
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avatar_path', 'bio', 'job_title']));
        Schema::table('persons', function (Blueprint $table) {
            $table->dropIndex(['name_lookup']);
            $table->dropColumn('name_lookup');
        });
        Schema::table('households', function (Blueprint $table) {
            $table->dropIndex(['camp_id', 'urgent_need']);
            $table->dropIndex(['identity_lookup']);
            $table->dropIndex(['name_lookup']);
            $table->dropColumn(['urgent_need', 'identity_lookup', 'name_lookup']);
        });
    }
};
