<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 120);
            $table->string('email', 190)->index();
            $table->string('phone', 20);
            $table->enum('participation_format', ['individual', 'team'])->default('individual');
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained('directions')->restrictOnDelete()->cascadeOnUpdate();
            $table->text('comment')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->string('reject_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE volunteer_applications
            ADD COLUMN pending_email VARCHAR(190)
            GENERATED ALWAYS AS (CASE WHEN status = 'pending' THEN LOWER(TRIM(email)) ELSE NULL END) VIRTUAL,
            ADD UNIQUE INDEX volunteer_applications_pending_email_unique (pending_email)
        ");

        Schema::create('volunteer_application_availabilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('volunteer_application_id');
            $table->string('time_slot', 60);
            $table->timestamps();

            $table->foreign('volunteer_application_id', 'fk_vol_app_avail_app_id')
                ->references('id')
                ->on('volunteer_applications')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('title', 200);
            $table->text('body');
            $table->string('url', 255)->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
            $table->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('actor_label', 150);
            $table->string('action', 100)->index();
            $table->string('auditable_type', 100)->nullable()->index();
            $table->unsignedBigInteger('auditable_id')->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('volunteer_application_availabilities');
        Schema::dropIfExists('volunteer_applications');
    }
};
