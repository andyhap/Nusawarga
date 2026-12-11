<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('applicant_resident_id')
                ->constrained('residents')
                ->restrictOnDelete();
            $table->foreignId('document_type_id')
                ->constrained('document_types')
                ->restrictOnDelete();
            $table->string('kind', 20)->default('baru');
            $table->foreignId('source_request_id')
                ->nullable()
                ->constrained('document_requests')
                ->restrictOnDelete();
            $table->string('purpose', 255);
            $table->jsonb('field_values')->default('{}');
            $table->jsonb('applicant_snapshot')->nullable();
            $table->string('status', 20)->default('diajukan');
            $table->text('status_note')->nullable();
            $table->smallInteger('letter_year')->nullable();
            $table->integer('letter_sequence')->nullable();
            $table->string('letter_number', 60)->nullable();
            $table->foreignId('template_id')
                ->nullable()
                ->constrained('document_templates')
                ->restrictOnDelete();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->integer('printed_count')->default(0);
            $table->timestampTz('forwarded_to_rw_at')->nullable();
            $table->text('forwarded_note')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('document_type_id');
            $table->index('letter_number');
        });

        Schema::create('letter_number_counters', function (Blueprint $table): void {
            $table->smallInteger('year')->primary();
            $table->integer('last_sequence')->default(0);
            $table->timestampTz('updated_at')->nullable();
        });

        Schema::create('document_request_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('request_id')
                ->constrained('document_requests')
                ->restrictOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['request_id', 'created_at']);
        });

        Schema::create('document_attachments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('request_id')
                ->constrained('document_requests')
                ->restrictOnDelete();
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 50);
            $table->integer('size_bytes');
            $table->char('sha256', 64);
            $table->boolean('is_encrypted')->default(true);
            $table->timestampTz('created_at')->useCurrent();

            $table->index('request_id');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE document_requests
                ADD CONSTRAINT document_requests_kind_check
                CHECK (kind IN ('baru', 'salinan'));

            ALTER TABLE document_requests
                ADD CONSTRAINT document_requests_status_check
                CHECK (status IN (
                    'diajukan',
                    'perlu_perbaikan',
                    'diverifikasi',
                    'disetujui',
                    'ditolak',
                    'dibatalkan',
                    'dicetak',
                    'siap_diambil',
                    'diambil'
                ));

            ALTER TABLE document_requests
                ADD CONSTRAINT document_requests_kind_source_check
                CHECK (
                    (kind = 'baru' AND source_request_id IS NULL)
                    OR (kind = 'salinan' AND source_request_id IS NOT NULL)
                );

            ALTER TABLE document_requests
                ADD CONSTRAINT document_requests_printed_count_check
                CHECK (printed_count >= 0);

            CREATE UNIQUE INDEX document_requests_baru_letter_number_unique
                ON document_requests (letter_year, letter_sequence)
                WHERE kind = 'baru';

            ALTER TABLE letter_number_counters
                ADD CONSTRAINT letter_number_counters_last_sequence_check
                CHECK (last_sequence >= 0);

            ALTER TABLE document_attachments
                ADD CONSTRAINT document_attachments_size_bytes_check
                CHECK (size_bytes > 0);
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('document_request_logs');
        Schema::dropIfExists('letter_number_counters');
        Schema::dropIfExists('document_requests');
    }
};
