<?php

use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('records audit logs with masked sensitive before/after values', function (): void {
    $actor = User::factory()->create();
    $this->actingAs($actor);

    $log = app(AuditLogger::class)->log(
        action: 'resident.updated',
        subject: $actor,
        before: [
            'name' => 'Warga Contoh Lama',
            'nik' => '6408012345670001',
            'password' => 'rahasia-lama',
            'nested' => [
                'kk_number' => '6408010101010099',
                'nik_encrypted' => 'v1:abcd1234:ciphertext',
            ],
        ],
        after: [
            'name' => 'Warga Contoh Baru',
            'nik' => '6408012345670002',
            'password' => 'rahasia-baru',
        ],
    );

    $fresh = AuditLog::query()->findOrFail($log->id);

    expect($fresh->actor_user_id)->toBe($actor->id)
        ->and($fresh->action)->toBe('resident.updated')
        ->and($fresh->subject_id)->toBe((string) $actor->id)
        ->and($fresh->before)->toEqual([
            'name' => 'Warga Contoh Lama',
            'nik' => '****0001',
            'password' => '[REDACTED]',
            'nested' => [
                'kk_number' => '****0099',
                'nik_encrypted' => '[REDACTED]',
            ],
        ])
        ->and($fresh->after)->toEqual([
            'name' => 'Warga Contoh Baru',
            'nik' => '****0002',
            'password' => '[REDACTED]',
        ]);
});

it('prevents UPDATE on audit_logs at the database level', function (): void {
    $log = app(AuditLogger::class)->log(
        action: 'system.test',
        actorLabel: 'artisan',
    );

    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('id', $log->id)->update(['action' => 'tampered'])))
        ->toThrow(QueryException::class, 'append-only');

    expect(AuditLog::query()->where('id', $log->id)->value('action'))->toBe('system.test');
});

it('prevents DELETE on audit_logs at the database level', function (): void {
    $log = app(AuditLogger::class)->log(
        action: 'system.test',
        actorLabel: 'artisan',
    );

    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('id', $log->id)->delete()))
        ->toThrow(QueryException::class, 'append-only');

    expect(AuditLog::query()->where('id', $log->id)->exists())->toBeTrue();
});

it('revokes UPDATE and DELETE privileges on audit_logs from nusawarga_app', function (): void {
    $roleExists = DB::selectOne("SELECT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'nusawarga_app') AS exists");

    if (! ($roleExists->exists ?? false)) {
        $this->markTestSkipped('Role nusawarga_app tidak tersedia pada klaster PostgreSQL ini.');
    }

    $privileges = DB::selectOne("
        SELECT
            has_table_privilege('nusawarga_app', 'audit_logs', 'UPDATE') AS can_update,
            has_table_privilege('nusawarga_app', 'audit_logs', 'DELETE') AS can_delete
    ");

    expect($privileges->can_update)->toBeFalse()
        ->and($privileges->can_delete)->toBeFalse();
});
