<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('title', 200);
            $table->text('body_html');
            $table->string('image_path', 255)->nullable();
            $table->string('image_mime', 50)->nullable();
            $table->string('image_original_name', 255)->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestampTz('published_at');
            $table->timestampTz('expires_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->index(['is_pinned', 'published_at']);
            $table->index(['published_at', 'expires_at']);
        });

        DB::statement(
            'ALTER TABLE announcements ADD CONSTRAINT announcements_expires_after_published '
            .'CHECK (expires_at IS NULL OR expires_at > published_at)',
        );

        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('location', 200);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->index('starts_at');
        });

        DB::statement(
            'ALTER TABLE events ADD CONSTRAINT events_ends_after_starts '
            .'CHECK (ends_at > starts_at)',
        );

        Schema::create('event_rsvps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')
                ->constrained('events')
                ->cascadeOnDelete();
            $table->foreignId('household_id')
                ->constrained('households')
                ->cascadeOnDelete();
            $table->boolean('attending');
            $table->smallInteger('headcount')->default(0);
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['event_id', 'household_id']);
            $table->index(['event_id', 'attending']);
        });

        DB::statement(
            'ALTER TABLE event_rsvps ADD CONSTRAINT event_rsvps_headcount_check '
            .'CHECK (headcount >= 0 AND ((attending = true AND headcount >= 1) OR (attending = false AND headcount = 0)))',
        );

        Schema::create('emergency_contacts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('category', 30);
            $table->string('name', 150);
            $table->string('phone', 40);
            $table->text('address')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->index(['category', 'sort_order']);
        });

        DB::statement(
            'ALTER TABLE emergency_contacts ADD CONSTRAINT emergency_contacts_category_check '
            ."CHECK (category IN ('puskesmas', 'damkar', 'polisi', 'ambulans', 'lainnya'))",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_contacts');
        Schema::dropIfExists('event_rsvps');
        Schema::dropIfExists('events');
        Schema::dropIfExists('announcements');
    }
};
