<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('original_filename', 255);
            $table->string('file_format', 10);
            $table->string('status', 20)->default('validated');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('households_count')->default(0);
            $table->unsignedInteger('residents_count')->default(0);
            $table->string('source_file_path', 255)->nullable();
            $table->timestampTz('source_expires_at')->nullable();
            $table->char('credential_token_hash', 64)->nullable()->unique();
            $table->string('credential_file_path', 255)->nullable();
            $table->timestampTz('credential_expires_at')->nullable();
            $table->timestampTz('credential_downloaded_at')->nullable();
            $table->timestampTz('committed_at')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['created_by', 'status']);
            $table->index('source_expires_at');
            $table->index('credential_expires_at');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE resident_import_batches
                ADD CONSTRAINT resident_import_batches_file_format_check
                CHECK (file_format IN ('xlsx', 'csv'));

            ALTER TABLE resident_import_batches
                ADD CONSTRAINT resident_import_batches_status_check
                CHECK (status IN ('validated', 'committed', 'expired'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_import_batches');
    }
};
