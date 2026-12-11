<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->jsonb('data');
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
            $table->index('created_at');
        });

        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();
            $table->string('to_number', 16)->nullable();
            $table->string('template_key', 50);
            $table->text('body');
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('status', 20)->default('queued');
            $table->smallInteger('attempts')->default(0);
            $table->string('provider', 30);
            $table->string('provider_message_id', 120)->nullable();
            $table->text('last_error')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->foreignId('resent_from_id')
                ->nullable()
                ->constrained('whatsapp_messages')
                ->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['status', 'created_at']);
            $table->index(['household_id', 'created_at']);
            $table->index(['related_type', 'related_id']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE whatsapp_messages
                ADD CONSTRAINT whatsapp_messages_status_check
                CHECK (status IN ('queued', 'sent', 'failed'));

            ALTER TABLE whatsapp_messages
                ADD CONSTRAINT whatsapp_messages_attempts_check
                CHECK (attempts >= 0);
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('notifications');
    }
};
