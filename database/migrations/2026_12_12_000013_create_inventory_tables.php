<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->integer('total_units');
            $table->string('condition', 20)->default('baik');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['is_active', 'name']);
            $table->index('condition');
        });

        Schema::create('inventory_loans', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->integer('quantity');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('purpose', 255);
            $table->string('status', 20)->default('diajukan');
            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestampTz('borrowed_at')->nullable();
            $table->timestampTz('returned_at')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->text('return_note')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['item_id', 'status', 'start_date', 'end_date']);
            $table->index(['household_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE inventory_items
                ADD CONSTRAINT inventory_items_total_units_check
                CHECK (total_units > 0);

            ALTER TABLE inventory_items
                ADD CONSTRAINT inventory_items_condition_check
                CHECK (condition IN ('baik', 'rusak_ringan', 'rusak_berat'));

            ALTER TABLE inventory_loans
                ADD CONSTRAINT inventory_loans_quantity_check
                CHECK (quantity > 0);

            ALTER TABLE inventory_loans
                ADD CONSTRAINT inventory_loans_date_range_check
                CHECK (end_date >= start_date);

            ALTER TABLE inventory_loans
                ADD CONSTRAINT inventory_loans_status_check
                CHECK (status IN ('diajukan', 'disetujui', 'ditolak', 'dibatalkan', 'dipinjam', 'dikembalikan'));

            ALTER TABLE inventory_loans
                ADD CONSTRAINT inventory_loans_return_condition_check
                CHECK (return_condition IS NULL OR return_condition IN ('baik', 'rusak_ringan', 'rusak_berat'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_loans');
        Schema::dropIfExists('inventory_items');
    }
};
