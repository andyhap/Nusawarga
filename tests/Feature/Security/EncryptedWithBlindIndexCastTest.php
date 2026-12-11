<?php

use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Shared\Crypto\EncryptedWithBlindIndex;
use Illuminate\Database\Eloquent\Model;

it('populates encrypted, blind index, and last4 columns and decrypts on read', function (): void {
    $model = new class extends Model
    {
        protected $guarded = [];

        /** @return array<string, string> */
        protected function casts(): array
        {
            return [
                'nik_encrypted' => EncryptedWithBlindIndex::class,
                'kk_number' => EncryptedWithBlindIndex::class,
            ];
        }
    };

    $model->setAttribute('nik_encrypted', '6408 0123 4567 0001');
    $model->setAttribute('kk_number', '6408-0101-0101-0099');

    $rawAttributes = $model->getAttributes();

    expect($rawAttributes['nik_encrypted'])->toStartWith('v1:')
        ->and($rawAttributes['nik_bidx'])->toBe(app(BlindIndex::class)->compute('6408012345670001'))
        ->and($rawAttributes['nik_last4'])->toBe('0001')
        ->and($model->getAttribute('nik_encrypted'))->toBe('6408012345670001');

    expect($rawAttributes)->not->toHaveKey('kk_number')
        ->and($rawAttributes['kk_number_encrypted'])->toStartWith('v1:')
        ->and($rawAttributes['kk_number_bidx'])->toBe(app(BlindIndex::class)->compute('6408010101010099'))
        ->and($rawAttributes['kk_number_last4'])->toBe('0099')
        ->and($model->getAttribute('kk_number'))->toBe('6408010101010099');

    $model->setAttribute('nik_encrypted', null);
    $afterNull = $model->getAttributes();

    expect($afterNull['nik_encrypted'])->toBeNull()
        ->and($afterNull['nik_bidx'])->toBeNull()
        ->and($afterNull['nik_last4'])->toBeNull()
        ->and($model->getAttribute('nik_encrypted'))->toBeNull();
});
