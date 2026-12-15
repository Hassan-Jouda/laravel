<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->enum('area_type', ['governorate', 'locality', 'neighborhood']);
            $table->foreignId('parent_area_id')->nullable()->index()->constrained('areas');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title_ar', 100);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->index()->constrained('roles');
            $table->string('full_name', 150);
            $table->string('email', 190)->nullable()->unique();
            $table->text('phone')->nullable();
            $table->string('password', 255);
            $table->enum('status', ['active', 'suspended'])->index();
            $table->timestamps();
            $table->rememberToken();
        });

        Schema::create('camp_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->text('applicant_name');
            $table->text('applicant_phone');
            $table->string('applicant_relation', 100);
            $table->string('tracking_code', 80)->unique();
            $table->string('camp_name', 180);
            $table->foreignId('area_id')->index()->constrained('areas');
            $table->text('address_description');
            $table->unsignedInteger('estimated_households')->nullable();
            $table->unsignedInteger('estimated_residents')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'under_review', 'needs_info', 'approved', 'rejected'])->index();
            $table->foreignId('reviewed_by_id')->nullable()->index()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('camps', function (Blueprint $table) {
            $table->id();
            $table->string('camp_code', 30)->unique();
            $table->string('name', 180);
            $table->foreignId('area_id')->index()->constrained('areas');
            $table->text('address_description');
            $table->foreignId('source_request_id')->nullable()->unique()->index()->constrained('camp_registration_requests');
            $table->unsignedInteger('estimated_households')->nullable();
            $table->unsignedInteger('estimated_residents')->nullable();
            $table->enum('status', ['active', 'inactive', 'closed'])->index();
            $table->foreignId('created_by_user_id')->index()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('camp_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->index()->constrained('camps');
            $table->foreignId('user_id')->index()->constrained('users');
            $table->enum('assignment_type', ['primary', 'assistant']);
            $table->enum('status', ['active', 'ended'])->index();
            $table->date('assigned_at');
            $table->date('ended_at')->nullable();
            $table->timestamps();
            $table->unique(['camp_id', 'user_id']);
        });

        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->index()->constrained('camps');
            $table->string('household_code', 40)->unique();
            $table->text('shelter_code')->nullable();
            $table->unsignedInteger('declared_size');
            $table->enum('verification_status', ['unverified', 'verified', 'needs_review'])->index();
            $table->foreignId('registered_by_user_id')->index()->constrained('users');
            $table->timestamp('registered_at');
            $table->timestamps();
            $table->softDeletes();
            $table->text('reference_name');
            $table->string('shelter_token', 64);
            $table->unique(['camp_id', 'shelter_token']);
        });

        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->index()->constrained('households');
            $table->text('full_name');
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->enum('gender', ['female', 'male', 'other', 'undisclosed'])->nullable();
            $table->boolean('is_household_head');
            $table->text('phone')->nullable();
            $table->enum('person_status', ['active', 'inactive'])->index();
            $table->timestamps();
            $table->softDeletes();
            $table->string('name_token', 64);
            $table->unique(['household_id', 'name_token']);
            $table->unsignedTinyInteger('head_slot')->nullable();
            $table->unique(['household_id', 'head_slot']);
        });

        Schema::create('aid_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 140);
            $table->string('unit', 40);
            $table->timestamps();
        });

        Schema::create('aid_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->foreignId('aid_type_id')->index()->constrained('aid_types');
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->enum('status', ['draft', 'planned', 'active', 'closed'])->index();
            $table->text('eligibility_notes')->nullable();
            $table->foreignId('created_by_user_id')->index()->constrained('users');
            $table->timestamps();
            $table->unsignedInteger('unit_budget');
        });

        Schema::create('camp_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->index()->constrained('aid_campaigns');
            $table->foreignId('camp_id')->index()->constrained('camps');
            $table->unsignedInteger('planned_households');
            $table->unsignedInteger('planned_units');
            $table->foreignId('assigned_staff_id')->nullable()->index()->constrained('users');
            $table->enum('status', ['planned', 'approved', 'completed'])->index();
            $table->timestamps();
            $table->unique(['campaign_id', 'camp_id']);
            $table->unsignedInteger('units_per_household')->default(1);
        });

        Schema::create('distribution_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_id')->index()->constrained('camp_allocations');
            $table->date('event_date');
            $table->text('location_note')->nullable();
            $table->enum('status', ['scheduled', 'ongoing', 'completed', 'cancelled'])->index();
            $table->foreignId('created_by_user_id')->index()->constrained('users');
            $table->timestamps();
            $table->unique(['allocation_id', 'event_date']);
        });

        Schema::create('distribution_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->index()->constrained('distribution_events');
            $table->foreignId('household_id')->index()->constrained('households');
            $table->foreignId('recipient_person_id')->nullable()->index()->constrained('persons');
            $table->unsignedInteger('units_received');
            $table->string('receipt_reference', 60)->unique();
            $table->timestamp('received_at')->nullable();
            $table->enum('status', ['delivered', 'not_received', 'cancelled'])->index();
            $table->foreignId('recorded_by_user_id')->index()->constrained('users');
            $table->timestamps();
            $table->unique(['event_id', 'household_id']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->index()->constrained('camps');
            $table->foreignId('household_id')->nullable()->index()->constrained('households');
            $table->enum('category', ['correction', 'assistance', 'conduct', 'other']);
            $table->text('description');
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed'])->index();
            $table->foreignId('assigned_to_user_id')->nullable()->index()->constrained('users');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by_user_id')->constrained('users');
            $table->text('resolution')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->index()->constrained('users');
            $table->string('action', 100);
            $table->string('target_type', 100);
            $table->unsignedBigInteger('target_id')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->json('metadata_redacted')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('distribution_records');
        Schema::dropIfExists('distribution_events');
        Schema::dropIfExists('camp_allocations');
        Schema::dropIfExists('aid_campaigns');
        Schema::dropIfExists('aid_types');
        Schema::dropIfExists('persons');
        Schema::dropIfExists('households');
        Schema::dropIfExists('camp_assignments');
        Schema::dropIfExists('camps');
        Schema::dropIfExists('camp_registration_requests');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('areas');
    }
};
