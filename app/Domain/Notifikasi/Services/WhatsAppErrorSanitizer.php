<?php

namespace App\Domain\Notifikasi\Services;

use Illuminate\Support\Str;

final class WhatsAppErrorSanitizer
{
    public const int MAX_LENGTH = 500;

    public static function sanitize(string $message): string
    {
        $clean = trim($message);

        $token = config('nusawarga.whatsapp.api_token');

        if (is_string($token) && $token !== '') {
            $clean = str_replace($token, '[REDACTED]', $clean);
        }

        // Hapus token Authorization/Bearer dan query parameter token/key yang mungkin terbawa error HTTP
        $clean = (string) preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i', 'Bearer [REDACTED]', $clean);
        $clean = (string) preg_replace('/([?&](?:token|api_token|apikey|api_key|key|secret)=)[^&\s]+/i', '$1[REDACTED]', $clean);
        $clean = (string) preg_replace('/(?<!\d)\d{16}(?!\d)/', '[REDACTED_ID]', $clean);

        if ($clean === '') {
            return 'Gagal mengirim pesan WhatsApp.';
        }

        return Str::limit($clean, self::MAX_LENGTH, '...');
    }
}
