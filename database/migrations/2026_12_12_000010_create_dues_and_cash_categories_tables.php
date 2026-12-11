<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dues_types', function (Blueprint $table): void {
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

        Schema::create('dues_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('dues_type_id')
                ->constrained('dues_types')
                ->restrictOnDelete();
            $table->bigInteger('amount');
            $table->date('effective_from');
            $table->string('status', 20);
            $table->foreignId('proposed_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['dues_type_id', 'status', 'effective_from']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('cash_categories', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 100);
            $table->string('direction', 10);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->unique(['name', 'direction']);
            $table->index(['direction', 'is_active']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE dues_rates
                ADD CONSTRAINT dues_rates_amount_check
                CHECK (amount > 0);

            ALTER TABLE dues_rates
                ADD CONSTRAINT dues_rates_effective_from_first_of_month_check
                CHECK (EXTRACT(DAY FROM effective_from) = 1);

            ALTER TABLE dues_rates
                ADD CONSTRAINT dues_rates_status_check
                CHECK (status IN ('draf', 'disetujui', 'ditolak'));

            ALTER TABLE dues_rates
                ADD CONSTRAINT dues_rates_decision_fields_check
                CHECK (
                    (status = 'draf' AND approved_by IS NULL AND approved_at IS NULL)
                    OR (status = 'disetujui' AND approved_by IS NOT NULL AND approved_at IS NOT NULL)
                    OR (status = 'ditolak' AND approved_by IS NOT NULL AND approved_at IS NOT NULL AND decision_note IS NOT NULL)
                );

            CREATE UNIQUE INDEX dues_rates_unique_approved_effective_from
                ON dues_rates (dues_type_id, effective_from)
                WHERE status = 'disetujui';

            ALTER TABLE cash_categories
                ADD CONSTRAINT cash_categories_direction_check
                CHECK (direction IN ('masuk', 'keluar'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_categories');
        Schema::dropIfExists('dues_rates');
        Schema::dropIfExists('dues_types');
    }
};
