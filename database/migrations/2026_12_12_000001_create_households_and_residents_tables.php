<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->text('kk_number_encrypted');
            $table->char('kk_number_bidx', 64)->unique();
            $table->char('kk_number_last4', 4);
            $table->text('address');
            $table->string('rt', 3)->default('066');
            $table->string('rw', 3)->default('001');
            $table->string('village', 100);
            $table->string('district', 100);
            $table->string('regency', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->nullable();
            $table->string('residency_status', 20);
            $table->string('whatsapp_number', 16)->nullable();
            $table->date('registered_on');
            $table->date('billing_start_month');
            $table->string('status', 20)->default('aktif');
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index('status');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE households
                ADD CONSTRAINT households_residency_status_check
                CHECK (residency_status IN ('tetap', 'pendatang'));

            ALTER TABLE households
                ADD CONSTRAINT households_status_check
                CHECK (status IN ('aktif', 'pindah', 'nonaktif'));

            ALTER TABLE households
                ADD CONSTRAINT households_billing_start_month_first_day_check
                CHECK (EXTRACT(DAY FROM billing_start_month) = 1);

            CREATE INDEX households_address_trgm_idx
                ON households USING gin (lower(address) gin_trgm_ops);
        SQL);

        Schema::create('residents', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->text('nik_encrypted');
            $table->char('nik_bidx', 64)->unique();
            $table->char('nik_last4', 4);
            $table->string('full_name', 150);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('gender', 1);
            $table->string('religion', 20);
            $table->string('marital_status', 20);
            $table->string('education', 50);
            $table->string('occupation', 100);
            $table->string('citizenship', 3)->default('WNI');
            $table->string('blood_type', 2)->default('-');
            $table->string('family_relationship', 20);
            $table->string('father_name', 150);
            $table->string('mother_name', 150);
            $table->string('status', 20)->default('aktif');
            $table->date('status_changed_on')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['household_id', 'status']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE residents
                ADD CONSTRAINT residents_gender_check
                CHECK (gender IN ('L', 'P'));

            ALTER TABLE residents
                ADD CONSTRAINT residents_religion_check
                CHECK (religion IN ('islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu', 'kepercayaan'));

            ALTER TABLE residents
                ADD CONSTRAINT residents_marital_status_check
                CHECK (marital_status IN ('belum_kawin', 'kawin', 'cerai_hidup', 'cerai_mati'));

            ALTER TABLE residents
                ADD CONSTRAINT residents_citizenship_check
                CHECK (citizenship IN ('WNI', 'WNA'));

            ALTER TABLE residents
                ADD CONSTRAINT residents_blood_type_check
                CHECK (blood_type IN ('A', 'B', 'AB', 'O', '-'));

            ALTER TABLE residents
                ADD CONSTRAINT residents_family_relationship_check
                CHECK (family_relationship IN (
                    'kepala_keluarga',
                    'suami',
                    'istri',
                    'anak',
                    'menantu',
                    'cucu',
                    'orang_tua',
                    'mertua',
                    'famili_lain',
                    'lainnya'
                ));

            ALTER TABLE residents
                ADD CONSTRAINT residents_status_check
                CHECK (status IN ('aktif', 'pindah', 'meninggal'));

            CREATE UNIQUE INDEX residents_one_active_head_per_household
                ON residents (household_id)
                WHERE family_relationship = 'kepala_keluarga' AND status = 'aktif';

            CREATE INDEX residents_full_name_trgm_idx
                ON residents USING gin (lower(full_name) gin_trgm_ops);
        SQL);

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('household_id')
                ->references('id')
                ->on('households')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['household_id']);
        });

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS residents_full_name_trgm_idx;
            DROP INDEX IF EXISTS residents_one_active_head_per_household;
        SQL);
        Schema::dropIfExists('residents');

        DB::unprepared('DROP INDEX IF EXISTS households_address_trgm_idx;');
        Schema::dropIfExists('households');
    }
};
