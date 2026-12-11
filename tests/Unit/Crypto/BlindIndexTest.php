<?php

use App\Domain\Shared\Crypto\BlindIndex;

it('produces identical 64-char hex HMAC for equivalent digit inputs', function (): void {
    $key = 'base64:'.base64_encode(random_bytes(32));
    $blindIndex = new BlindIndex($key);

    $hashA = $blindIndex->compute('6408012345670001');
    $hashB = $blindIndex->compute('6408-0123 4567.0001');

    expect($hashA)->toBe($hashB)
        ->and($hashA)->toMatch('/^[0-9a-f]{64}$/')
        ->and($blindIndex->compute('6408012345670002'))->not->toBe($hashA);
});

it('produces different hashes for different keys', function (): void {
    $indexA = new BlindIndex('base64:'.base64_encode(random_bytes(32)));
    $indexB = new BlindIndex('base64:'.base64_encode(random_bytes(32)));

    expect($indexA->compute('6408012345670001'))
        ->not->toBe($indexB->compute('6408012345670001'));
});

it('extracts last4 and masks identifiers', function (): void {
    expect(BlindIndex::last4('6408 0123 4567 0001'))->toBe('0001')
        ->and(BlindIndex::mask('6408012345670001'))->toBe('****0001')
        ->and(BlindIndex::maskLast4('0001'))->toBe('****0001');
});

it('rejects invalid keys and inputs without digits', function (): void {
    expect(fn (): BlindIndex => new BlindIndex('base64:'.base64_encode('pendek')))
        ->toThrow(InvalidArgumentException::class);

    $blindIndex = new BlindIndex('base64:'.base64_encode(random_bytes(32)));

    expect(fn (): string => $blindIndex->compute('---   '))
        ->toThrow(InvalidArgumentException::class);
});
