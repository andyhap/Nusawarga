<?php

use App\Domain\Shared\Crypto\FieldEncrypter;
use Illuminate\Contracts\Encryption\DecryptException;

it('encrypts with random IV and decrypts back to original plaintext', function (): void {
    $key = 'base64:'.base64_encode(random_bytes(32));
    $encrypter = new FieldEncrypter($key);

    $plaintext = '6408012345670001';
    $first = $encrypter->encrypt($plaintext);
    $second = $encrypter->encrypt($plaintext);

    expect($first)->not->toBe($second)
        ->and($first)->toMatch('/^v1:[0-9a-f]{8}:[A-Za-z0-9+\/=]+$/')
        ->and($encrypter->decrypt($first))->toBe($plaintext)
        ->and($encrypter->decrypt($second))->toBe($plaintext)
        ->and($encrypter->needsReencryption($first))->toBeFalse();
});

it('decrypts ciphertext created with a previous key during key rotation', function (): void {
    $oldKey = 'base64:'.base64_encode(random_bytes(32));
    $newKey = 'base64:'.base64_encode(random_bytes(32));

    $oldEncrypter = new FieldEncrypter($oldKey);
    $ciphertext = $oldEncrypter->encrypt('6408012345670099');

    $rotatedEncrypter = new FieldEncrypter($newKey, [$oldKey]);

    expect($rotatedEncrypter->decrypt($ciphertext))->toBe('6408012345670099')
        ->and($rotatedEncrypter->needsReencryption($ciphertext))->toBeTrue();

    $reencrypted = $rotatedEncrypter->encrypt('6408012345670099');

    expect($rotatedEncrypter->needsReencryption($reencrypted))->toBeFalse()
        ->and($rotatedEncrypter->decrypt($reencrypted))->toBe('6408012345670099');
});

it('rejects tampered ciphertext, tampered header, or unknown key', function (): void {
    $keyA = 'base64:'.base64_encode(random_bytes(32));
    $keyB = 'base64:'.base64_encode(random_bytes(32));

    $encrypterA = new FieldEncrypter($keyA);
    $encrypterB = new FieldEncrypter($keyB);

    $ciphertext = $encrypterA->encrypt('6408012345670001');

    expect(fn (): string => $encrypterB->decrypt($ciphertext))
        ->toThrow(DecryptException::class);

    [$version, $keyId, $encoded] = explode(':', $ciphertext, 3);
    $raw = base64_decode($encoded, true);
    assert(is_string($raw));
    $tamperedRaw = $raw;
    $tamperedRaw[15] = chr(ord($tamperedRaw[15]) ^ 0xFF);
    $tampered = "{$version}:{$keyId}:".base64_encode($tamperedRaw);

    expect(fn (): string => $encrypterA->decrypt($tampered))
        ->toThrow(DecryptException::class);

    expect(fn (): string => $encrypterA->decrypt('v2:'.$keyId.':'.$encoded))
        ->toThrow(DecryptException::class);
});

it('rejects empty or invalid-length encryption keys', function (): void {
    expect(fn (): FieldEncrypter => new FieldEncrypter(''))
        ->toThrow(InvalidArgumentException::class);

    expect(fn (): FieldEncrypter => new FieldEncrypter('base64:'.base64_encode('terlalu-pendek')))
        ->toThrow(InvalidArgumentException::class);
});
