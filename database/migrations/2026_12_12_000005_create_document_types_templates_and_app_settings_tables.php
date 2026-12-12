<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('attachment_policy', 20)->default('none');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index('is_active');
            $table->index('name');
        });

        Schema::create('document_type_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_type_id')
                ->constrained('document_types')
                ->restrictOnDelete();
            $table->string('key', 40);
            $table->string('label', 100);
            $table->string('input_type', 20);
            $table->jsonb('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->integer('max_length')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->unique(['document_type_id', 'key']);
            $table->index(['document_type_id', 'sort_order']);
        });

        Schema::create('document_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_type_id')
                ->constrained('document_types')
                ->restrictOnDelete();
            $table->integer('version');
            $table->text('body_html');
            $table->jsonb('field_snapshot');
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['document_type_id', 'version']);
            $table->index(['document_type_id', 'created_at']);
        });

        Schema::table('document_types', function (Blueprint $table): void {
            $table->foreignId('current_template_id')
                ->nullable()
                ->after('is_active')
                ->constrained('document_templates')
                ->restrictOnDelete();
        });

        Schema::create('app_settings', function (Blueprint $table): void {
            $table->string('key', 80)->primary();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE document_types
                ADD CONSTRAINT document_types_code_format_check
                CHECK (code ~ '^[A-Z0-9_-]{2,20}$');

            ALTER TABLE document_types
                ADD CONSTRAINT document_types_attachment_policy_check
                CHECK (attachment_policy IN ('none', 'optional', 'required'));

            ALTER TABLE document_type_fields
                ADD CONSTRAINT document_type_fields_key_format_check
                CHECK (key ~ '^[a-z][a-z0-9_]*$');

            ALTER TABLE document_type_fields
                ADD CONSTRAINT document_type_fields_input_type_check
                CHECK (input_type IN ('text', 'textarea', 'date', 'number', 'select'));

            ALTER TABLE document_type_fields
                ADD CONSTRAINT document_type_fields_max_length_check
                CHECK (max_length IS NULL OR max_length > 0);

            ALTER TABLE document_templates
                ADD CONSTRAINT document_templates_version_check
                CHECK (version > 0);

            CREATE OR REPLACE FUNCTION prevent_document_templates_modification()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'document_templates bersifat immutable dan tidak dapat diubah atau dihapus';
            END;
            $$;

            CREATE TRIGGER document_templates_immutable
                BEFORE UPDATE OR DELETE ON document_templates
                FOR EACH ROW
                EXECUTE FUNCTION prevent_document_templates_modification();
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
                        EXECUTE format('REVOKE UPDATE, DELETE ON TABLE document_templates FROM %I', target_role);
                    END IF;
                END LOOP;
            END
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS document_templates_immutable ON document_templates;
            DROP FUNCTION IF EXISTS prevent_document_templates_modification();
        SQL);

        Schema::table('document_types', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_template_id');
        });

        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('document_type_fields');
        Schema::dropIfExists('document_types');
    }
};
