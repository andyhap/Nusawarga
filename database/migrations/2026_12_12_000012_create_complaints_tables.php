<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('reporter_user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('category', 30);
            $table->string('title', 150);
            $table->text('description');
            $table->string('location', 255);
            $table->string('status', 20)->default('diterima');
            $table->boolean('is_public')->default(false);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'created_at']);
            $table->index(['is_public', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('category');
        });

        Schema::create('complaint_photos', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('complaint_id')
                ->constrained('complaints')
                ->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 50);
            $table->integer('size_bytes');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->string('kind', 20);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['complaint_id', 'kind']);
        });

        Schema::create('complaint_updates', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('complaint_id')
                ->constrained('complaints')
                ->cascadeOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->text('response');
            $table->foreignId('photo_id')
                ->nullable()
                ->constrained('complaint_photos')
                ->nullOnDelete();
            $table->foreignId('actor_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['complaint_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE complaints
                ADD CONSTRAINT complaints_category_check
                CHECK (category IN ('kebersihan', 'keamanan', 'infrastruktur', 'sosial', 'lainnya'));

            ALTER TABLE complaints
                ADD CONSTRAINT complaints_status_check
                CHECK (status IN ('diterima', 'diproses', 'selesai', 'ditolak'));

            ALTER TABLE complaint_photos
                ADD CONSTRAINT complaint_photos_kind_check
                CHECK (kind IN ('laporan', 'penyelesaian'));

            ALTER TABLE complaint_updates
                ADD CONSTRAINT complaint_updates_from_status_check
                CHECK (from_status IN ('diterima', 'diproses', 'selesai', 'ditolak'));

            ALTER TABLE complaint_updates
                ADD CONSTRAINT complaint_updates_to_status_check
                CHECK (to_status IN ('diterima', 'diproses', 'selesai', 'ditolak'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_updates');
        Schema::dropIfExists('complaint_photos');
        Schema::dropIfExists('complaints');
    }
};
