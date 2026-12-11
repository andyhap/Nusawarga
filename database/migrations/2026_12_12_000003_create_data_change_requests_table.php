<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('resident_id')
                ->nullable()
                ->constrained('residents')
                ->restrictOnDelete();
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->jsonb('changes');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('resident_id');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE data_change_requests
                ADD CONSTRAINT data_change_requests_status_check
                CHECK (status IN ('menunggu', 'disetujui', 'ditolak'));

            ALTER TABLE data_change_requests
                ADD CONSTRAINT data_change_requests_rejection_note_check
                CHECK (status <> 'ditolak' OR (review_note IS NOT NULL AND length(btrim(review_note)) > 0));

            ALTER TABLE data_change_requests
                ADD CONSTRAINT data_change_requests_review_metadata_check
                CHECK (status = 'menunggu' OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL));

            CREATE UNIQUE INDEX data_change_requests_one_pending_per_resident
                ON data_change_requests (resident_id)
                WHERE status = 'menunggu' AND resident_id IS NOT NULL;

            CREATE UNIQUE INDEX data_change_requests_one_pending_per_household
                ON data_change_requests (household_id)
                WHERE status = 'menunggu' AND resident_id IS NULL;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('data_change_requests');
    }
};
