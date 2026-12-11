<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateCryptoKeysCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nusawarga:crypto:generate-keys';

    /**
     * @var string
     */
    protected $description = 'Hasilkan DATA_ENCRYPTION_KEY dan BLIND_INDEX_KEY acak (32 byte, base64) tanpa menulis file.';

    public function handle(): int
    {
        $dataEncryptionKey = 'base64:'.base64_encode(random_bytes(32));
        $blindIndexKey = 'base64:'.base64_encode(random_bytes(32));

        $this->line("DATA_ENCRYPTION_KEY={$dataEncryptionKey}");
        $this->line("BLIND_INDEX_KEY={$blindIndexKey}");
        $this->newLine();
        $this->warn('Salin kunci di atas ke .env secara manual. Jangan commit ke Git dan simpan cadangan kunci terpisah dari backup database.');

        return self::SUCCESS;
    }
}
