<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bansos_programs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index('is_active');
            $table->index('name');
        });

        Schema::create('bansos_criteria', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('program_id')
                ->constrained('bansos_programs')
                ->restrictOnDelete();
            $table->string('label', 160);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['program_id', 'sort_order']);
            $table->index(['program_id', 'is_active']);
        });

        Schema::create('household_bansos', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('program_id')
                ->constrained('bansos_programs')
                ->restrictOnDelete();
            $table->string('status', 20);
            $table->text('note')->nullable();
            $table->foreignId('decided_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('decided_at');
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->unique(['household_id', 'program_id']);
            $table->index(['program_id', 'status']);
            $table->index('household_id');
        });

        Schema::create('household_bansos_criteria', function (Blueprint $table): void {
            $table->foreignId('household_bansos_id')
                ->constrained('household_bansos')
                ->restrictOnDelete();
            $table->foreignId('criterion_id')
                ->constrained('bansos_criteria')
                ->restrictOnDelete();
            $table->boolean('is_met')->default(false);

            $table->primary(['household_bansos_id', 'criterion_id']);
            $table->index('criterion_id');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE bansos_criteria
                ADD CONSTRAINT bansos_criteria_sort_order_check
                CHECK (sort_order >= 0);

            ALTER TABLE household_bansos
                ADD CONSTRAINT household_bansos_status_check
                CHECK (status IN ('diusulkan', 'layak', 'tidak_layak', 'penerima'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('household_bansos_criteria');
        Schema::dropIfExists('household_bansos');
        Schema::dropIfExists('bansos_criteria');
        Schema::dropIfExists('bansos_programs');
    }
};
