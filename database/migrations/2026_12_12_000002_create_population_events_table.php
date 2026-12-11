<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('population_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_id')
                ->constrained('residents')
                ->restrictOnDelete();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->string('type', 20);
            $table->date('occurred_on');
            $table->foreignId('from_household_id')
                ->nullable()
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('to_household_id')
                ->nullable()
                ->constrained('households')
                ->restrictOnDelete();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'occurred_on']);
            $table->index(['resident_id', 'occurred_on']);
            $table->index('type');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE population_events
                ADD CONSTRAINT population_events_type_check
                CHECK (type IN (
                    'lahir',
                    'meninggal',
                    'pindah_masuk',
                    'pindah_keluar',
                    'pindah_kk',
                    'ganti_kepala'
                ));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('population_events');
    }
};
