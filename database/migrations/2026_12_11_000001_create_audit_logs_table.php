<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->timestampTz('occurred_at')->useCurrent();
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('actor_label', 100)->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 100)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->jsonb('before')->nullable();
            $table->jsonb('after')->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_user_id', 'occurred_at']);
            $table->index('occurred_at');
        });

        DB::statement('ALTER TABLE audit_logs ADD COLUMN ip inet');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_audit_logs_modification()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'audit_logs bersifat append-only dan tidak dapat diubah atau dihapus';
            END;
            $$;

            CREATE TRIGGER audit_logs_append_only
                BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW
                EXECUTE FUNCTION prevent_audit_logs_modification();
        SQL);

        $configuredAppRole = config('database.connections.pgsql.username');
        $appRole = is_string($configuredAppRole) ? trim($configuredAppRole) : '';

        DB::statement("SELECT set_config('nusawarga.app_role', ?, false)", [$appRole]);

        DB::unprepared(<<<'SQL'
            DO $$
            DECLARE
                target_role text;
            BEGIN
                FOREACH target_role IN ARRAY ARRAY[
                    coalesce(current_setting('nusawarga.app_role', true), ''),
                    current_database() || '_app'
                ] LOOP
                    IF target_role <> '' AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname = target_role) THEN
                        EXECUTE format('REVOKE UPDATE, DELETE ON TABLE audit_logs FROM %I', target_role);
                    END IF;
                END LOOP;
            END
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS audit_logs_append_only ON audit_logs;
            DROP FUNCTION IF EXISTS prevent_audit_logs_modification();
        SQL);

        Schema::dropIfExists('audit_logs');
    }
};
