<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'name',
                'email',
                'email_verified_at',
                'remember_token',
            ]);

            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('household_id')->nullable()->unique();
            $table->boolean('must_change_password')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('password_changed_at')->nullable();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE users ADD COLUMN username citext NOT NULL;
            ALTER TABLE users ADD CONSTRAINT users_username_unique UNIQUE (username);
            ALTER TABLE users ADD CONSTRAINT users_username_format CHECK (username::text ~ '^[a-z0-9._]{3,30}$');
            ALTER TABLE users
                ALTER COLUMN created_at TYPE timestamptz,
                ALTER COLUMN updated_at TYPE timestamptz;
        SQL);

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('role', 20);
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestampTz('assigned_at')->useCurrent();

            $table->primary(['user_id', 'role']);
            $table->index('role');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE user_roles
                ADD CONSTRAINT user_roles_role_check
                CHECK (role IN ('warga', 'sekretaris', 'bendahara', 'ketua'));

            CREATE UNIQUE INDEX one_ketua ON user_roles ((role)) WHERE role = 'ketua';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP INDEX IF EXISTS one_ketua;');
        Schema::dropIfExists('user_roles');

        DB::unprepared(<<<'SQL'
            ALTER TABLE users DROP CONSTRAINT IF EXISTS users_username_format;
            ALTER TABLE users DROP CONSTRAINT IF EXISTS users_username_unique;
            ALTER TABLE users DROP COLUMN IF EXISTS username;
        SQL);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'public_id',
                'household_id',
                'must_change_password',
                'is_active',
                'last_login_at',
                'password_changed_at',
            ]);

            $table->string('name')->default('');
            $table->string('email')->unique()->default('');
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }
};
