<?php

use App\Domain\Shared\Crypto\FieldEncrypter;
use Illuminate\Support\Facades\Artisan;

it('prints two distinct valid 32-byte base64 keys without writing files', function (): void {
    $exitCode = Artisan::call('nusawarga:crypto:generate-keys');
    $output = Artisan::output();

    expect($exitCode)->toBe(0);

    preg_match('/^DATA_ENCRYPTION_KEY=(base64:[A-Za-z0-9+\/=]+)$/m', $output, $dataKeyMatch);
    preg_match('/^BLIND_INDEX_KEY=(base64:[A-Za-z0-9+\/=]+)$/m', $output, $blindKeyMatch);

    expect($dataKeyMatch)->toHaveKey(1)
        ->and($blindKeyMatch)->toHaveKey(1)
        ->and($dataKeyMatch[1])->not->toBe($blindKeyMatch[1])
        ->and(strlen(FieldEncrypter::parseKey($dataKeyMatch[1])))->toBe(32)
        ->and(strlen(FieldEncrypter::parseKey($blindKeyMatch[1])))->toBe(32);
});
