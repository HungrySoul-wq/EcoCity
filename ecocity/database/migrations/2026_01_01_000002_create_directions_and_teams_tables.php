<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 60)->unique();
            $table->text('description')->nullable();
            $table->string('placeholder_path', 255);
            $table->timestamps();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamp('disbanded_at')->nullable()->index();
            $table->foreignId('disbanded_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('disband_reason', 500)->nullable();
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE teams
            ADD COLUMN active_name_key VARCHAR(120)
            GENERATED ALWAYS AS (
                CASE WHEN disbanded_at IS NULL
                THEN LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' '))
                ELSE NULL END
            ) VIRTUAL,
            ADD UNIQUE INDEX teams_active_name_unique (active_name_key)
        ");

        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->timestamp('joined_at');
            $table->timestamp('ended_at')->nullable()->index();
            $table->string('end_reason', 100)->nullable();
            $table->timestamps();
            $table->index(['team_id', 'ended_at']);
            $table->index(['user_id', 'ended_at']);
        });

        DB::statement("
            ALTER TABLE team_memberships
            ADD COLUMN active_user_id BIGINT UNSIGNED
            GENERATED ALWAYS AS (CASE WHEN ended_at IS NULL THEN user_id ELSE NULL END) VIRTUAL,
            ADD UNIQUE INDEX team_memberships_one_active_team_per_user (active_user_id),
            ADD COLUMN active_captain_team_id BIGINT UNSIGNED
            GENERATED ALWAYS AS (CASE WHEN ended_at IS NULL AND is_captain = 1 THEN team_id ELSE NULL END) VIRTUAL,
            ADD UNIQUE INDEX team_memberships_one_active_captain_per_team (active_captain_team_id)
        ");

        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'cancelled'])->default('pending')->index();
            $table->string('comment', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'team_id', 'status']);
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->char('token_hash', 64)->unique();
            $table->unsignedInteger('max_uses')->default(5);
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE team_invitations ADD CONSTRAINT team_invitations_max_uses_check CHECK (max_uses >= 1)');
        DB::statement('ALTER TABLE team_invitations ADD CONSTRAINT team_invitations_uses_count_check CHECK (uses_count <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_memberships');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('directions');
    }
};
