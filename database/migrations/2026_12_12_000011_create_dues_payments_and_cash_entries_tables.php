<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dues_payment_batches', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->date('paid_on');
            $table->string('method', 20);
            $table->text('note')->nullable();
            $table->bigInteger('total_amount');
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->boolean('is_self_household')->default(false);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'paid_on']);
            $table->index('recorded_by');
        });

        Schema::create('dues_payments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('batch_id')
                ->constrained('dues_payment_batches')
                ->restrictOnDelete();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->foreignId('dues_type_id')
                ->constrained('dues_types')
                ->restrictOnDelete();
            $table->date('period_month');
            $table->bigInteger('amount');
            $table->string('kind', 20);
            $table->text('note')->nullable();
            $table->string('status', 20);
            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignId('replaces_payment_id')
                ->nullable()
                ->constrained('dues_payments')
                ->restrictOnDelete();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->boolean('is_self_household')->default(false);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'dues_type_id', 'period_month']);
            $table->index(['status', 'period_month']);
            $table->index('batch_id');
            $table->index('replaces_payment_id');
        });

        Schema::create('cash_reports', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->date('period_month')->unique();
            $table->string('status', 20);
            $table->jsonb('snapshot');
            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('submitted_at');
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index('status');
        });

        Schema::create('cash_entries', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->date('entry_date');
            $table->string('direction', 10);
            $table->bigInteger('amount');
            $table->foreignId('dues_type_id')
                ->nullable()
                ->constrained('dues_types')
                ->restrictOnDelete();
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('cash_categories')
                ->restrictOnDelete();
            $table->text('description');
            $table->string('receipt_path', 255)->nullable();
            $table->string('source', 20);
            $table->foreignId('dues_payment_batch_id')
                ->nullable()
                ->constrained('dues_payment_batches')
                ->restrictOnDelete();
            $table->foreignId('reverses_entry_id')
                ->nullable()
                ->unique()
                ->constrained('cash_entries')
                ->restrictOnDelete();
            $table->foreignId('voided_dues_payment_id')
                ->nullable()
                ->unique()
                ->constrained('dues_payments')
                ->restrictOnDelete();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('entry_date');
            $table->index(['dues_type_id', 'entry_date']);
            $table->index(['source', 'entry_date']);
            $table->index('dues_payment_batch_id');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE dues_payment_batches
                ADD CONSTRAINT dues_payment_batches_method_check
                CHECK (method IN ('tunai', 'transfer'));

            ALTER TABLE dues_payment_batches
                ADD CONSTRAINT dues_payment_batches_total_amount_check
                CHECK (total_amount >= 0);

            ALTER TABLE dues_payments
                ADD CONSTRAINT dues_payments_period_month_first_day_check
                CHECK (EXTRACT(DAY FROM period_month) = 1);

            ALTER TABLE dues_payments
                ADD CONSTRAINT dues_payments_amount_check
                CHECK (amount >= 0);

            ALTER TABLE dues_payments
                ADD CONSTRAINT dues_payments_kind_amount_note_check
                CHECK (
                    (kind = 'keringanan' AND amount = 0 AND note IS NOT NULL)
                    OR (kind = 'bayar' AND amount > 0)
                );

            ALTER TABLE dues_payments
                ADD CONSTRAINT dues_payments_status_check
                CHECK (status IN ('aktif', 'dibatalkan'));

            ALTER TABLE dues_payments
                ADD CONSTRAINT dues_payments_void_fields_check
                CHECK (
                    status = 'aktif'
                    OR (voided_by IS NOT NULL AND voided_at IS NOT NULL AND void_reason IS NOT NULL)
                );

            CREATE UNIQUE INDEX dues_payments_unique_active_period
                ON dues_payments (household_id, dues_type_id, period_month)
                WHERE status = 'aktif';

            ALTER TABLE cash_reports
                ADD CONSTRAINT cash_reports_period_month_first_day_check
                CHECK (EXTRACT(DAY FROM period_month) = 1);

            ALTER TABLE cash_reports
                ADD CONSTRAINT cash_reports_status_check
                CHECK (status IN ('diajukan', 'terbit', 'ditolak'));

            ALTER TABLE cash_entries
                ADD CONSTRAINT cash_entries_direction_check
                CHECK (direction IN ('masuk', 'keluar'));

            ALTER TABLE cash_entries
                ADD CONSTRAINT cash_entries_amount_check
                CHECK (amount > 0);

            ALTER TABLE cash_entries
                ADD CONSTRAINT cash_entries_source_check
                CHECK (source IN ('iuran', 'manual', 'pembalik'));

            CREATE OR REPLACE FUNCTION prevent_cash_entries_modification()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'cash_entries bersifat append-only dan tidak dapat diubah atau dihapus';
            END;
            $$;

            CREATE TRIGGER cash_entries_append_only
                BEFORE UPDATE OR DELETE ON cash_entries
                FOR EACH ROW
                EXECUTE FUNCTION prevent_cash_entries_modification();

            CREATE OR REPLACE FUNCTION prevent_cash_entry_in_locked_month()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF EXISTS (
                    SELECT 1
                    FROM cash_reports
                    WHERE period_month = date_trunc('month', NEW.entry_date)::date
                      AND status IN ('diajukan', 'terbit')
                ) THEN
                    RAISE EXCEPTION 'Bulan kas sudah terkunci oleh laporan bulanan dan tidak dapat menerima entri baru'
                        USING ERRCODE = 'P0001';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER cash_entries_locked_month_guard
                BEFORE INSERT ON cash_entries
                FOR EACH ROW
                EXECUTE FUNCTION prevent_cash_entry_in_locked_month();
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
                        EXECUTE format('REVOKE UPDATE, DELETE ON TABLE cash_entries FROM %I', target_role);
                    END IF;
                END LOOP;
            END
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS cash_entries_locked_month_guard ON cash_entries;
            DROP FUNCTION IF EXISTS prevent_cash_entry_in_locked_month();
            DROP TRIGGER IF EXISTS cash_entries_append_only ON cash_entries;
            DROP FUNCTION IF EXISTS prevent_cash_entries_modification();
        SQL);

        Schema::dropIfExists('cash_entries');
        Schema::dropIfExists('cash_reports');
        Schema::dropIfExists('dues_payments');
        Schema::dropIfExists('dues_payment_batches');
    }
};
