<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direction_id')->constrained('directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('title', 150);
            $table->text('description');
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->index();
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at')->index();
            $table->string('location', 255);
            $table->unsignedInteger('max_participants');
            $table->enum('status', ['draft', 'registration_open', 'registration_closed', 'completed', 'cancelled'])
                ->default('draft')
                ->index();
            $table->string('cancel_reason', 1000)->nullable();
            $table->string('image_preview_path', 255)->nullable();
            $table->string('image_full_path', 255)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT events_max_participants_check CHECK (max_participants > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_end_after_start_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_registration_period_check CHECK (registration_ends_at >= registration_starts_at AND registration_ends_at <= starts_at)');

        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('comment', 1000)->nullable();
            $table->timestamps();
            $table->index(['event_id', 'created_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('status', [
                'confirmed',
                'waitlist',
                'cancelled_by_team',
                'excluded_by_admin',
                'cancelled_event',
                'waitlist_expired',
            ])->default('confirmed')->index();
            $table->unsignedInteger('people_count');
            $table->timestamp('waitlisted_at')->nullable()->index();
            $table->unsignedInteger('queue_position')->nullable();
            $table->string('exclude_reason', 1000)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
        });

        DB::statement('ALTER TABLE event_registrations ADD CONSTRAINT event_registrations_people_count_check CHECK (people_count >= 1)');
        DB::statement("
            ALTER TABLE event_registrations
            ADD COLUMN active_team_id BIGINT UNSIGNED
            GENERATED ALWAYS AS (CASE WHEN status IN ('confirmed', 'waitlist') THEN team_id ELSE NULL END) VIRTUAL,
            ADD UNIQUE INDEX event_registrations_one_active_team (event_id, active_team_id)
        ");

        Schema::create('event_registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->constrained('event_registrations')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 20);
            $table->timestamps();
            $table->index(['event_registration_id', 'user_id']);
        });

        Schema::create('event_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_member_id')->unique()->constrained('event_registration_members')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('attended')->default(false);
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('marked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_attendances');
        Schema::dropIfExists('event_registration_members');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_status_histories');
        Schema::dropIfExists('events');
    }
};
