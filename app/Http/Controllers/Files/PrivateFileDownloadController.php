<?php

namespace App\Http\Controllers\Files;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\PrivateFileRegistry;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Controller unduhan generik untuk seluruh file di storage/app/private.
 *
 * Otorisasi selalu diperiksa lewat Policy pemilik resource; penolakan menjawab
 * 404 agar keberadaan file milik KK lain tidak bocor (authorization.md §1).
 */
final class PrivateFileDownloadController extends Controller
{
    public function __construct(
        private readonly PrivateFileRegistry $registry,
        private readonly PrivateFileStore $store,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(Request $request, string $module, string $publicId): Response
    {
        $descriptor = $this->registry->resolve($module, $publicId);

        if ($descriptor === null) {
            abort(404);
        }

        $user = $request->user();

        if ($user === null || ! Gate::forUser($user)->allows($descriptor->policyAbility, $descriptor->policySubject)) {
            abort(404);
        }

        $bytes = $this->store->read($descriptor->path, $descriptor->isEncrypted);

        if ($bytes === null) {
            abort(404);
        }

        if ($descriptor->auditAction !== null) {
            $this->auditLogger->log($descriptor->auditAction, $descriptor->auditSubject);
        }

        return response($bytes, 200, [
            'Content-Type' => $descriptor->mime,
            'Content-Disposition' => $this->buildContentDisposition($descriptor->mime, $descriptor->originalName),
            'Content-Length' => (string) strlen($bytes),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function buildContentDisposition(string $mime, string $originalName): string
    {
        $disposition = in_array($mime, PrivateFileUploadOptions::IMAGE_MIMES, true)
            ? HeaderUtils::DISPOSITION_INLINE
            : HeaderUtils::DISPOSITION_ATTACHMENT;

        $filename = $this->sanitizeFilename($originalName);
        $fallback = $this->asciiFallback($filename);

        return HeaderUtils::makeDisposition($disposition, $filename, $fallback);
    }

    private function sanitizeFilename(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[\x00-\x1F\x7F"\/\\\\]+/', '', $base) ?? '';
        $cleaned = trim($cleaned);

        if ($cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return 'file';
        }

        return Str::limit($cleaned, 180, '');
    }

    private function asciiFallback(string $filename): string
    {
        $ascii = Str::ascii($filename);
        $cleaned = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $ascii) ?? '';
        $cleaned = trim($cleaned);

        return $cleaned !== '' ? $cleaned : 'file';
    }
}
