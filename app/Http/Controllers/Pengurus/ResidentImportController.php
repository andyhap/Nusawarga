<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Warga\Actions\CommitResidentImport;
use App\Domain\Warga\Actions\DownloadImportCredentials;
use App\Domain\Warga\Actions\ValidateResidentImport;
use App\Domain\Warga\Enums\ResidentImportBatchStatus;
use App\Domain\Warga\Models\ResidentImportBatch;
use App\Domain\Warga\Services\ResidentImportSchema;
use App\Domain\Warga\Services\ResidentImportWorkbookWriter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\CommitResidentImportRequest;
use App\Http\Requests\Pengurus\ValidateResidentImportRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ResidentImportController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        Gate::authorize('import-residents');

        /** @var User $actor */
        $actor = $request->user();

        $importResult = $request->session()->get('import_result');

        return Inertia::render('Pengurus/Impor/Index', $this->pageProps(
            actor: $actor,
            validation: null,
            importResult: is_array($importResult) ? $importResult : null,
        ));
    }

    public function template(ResidentImportWorkbookWriter $writer): Response
    {
        Gate::authorize('import-residents');

        $bytes = $writer->generateTemplateBytes();

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="templat-impor-warga-rt66.xlsx"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function validateImport(
        ValidateResidentImportRequest $request,
        ValidateResidentImport $action,
    ): InertiaResponse {
        /** @var User $actor */
        $actor = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $validated = $action->handle($file, $actor);

        return Inertia::render('Pengurus/Impor/Index', $this->pageProps(
            actor: $actor,
            validation: $validated->result->toInertiaPayload(
                originalFilename: $validated->originalFilename,
                batchPublicId: $validated->batch?->public_id,
            ),
            importResult: null,
        ));
    }

    public function commit(
        CommitResidentImportRequest $request,
        CommitResidentImport $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $batchPublicId = $request->validated('batch_public_id');
        $file = $request->file('file');

        $committed = $action->handle(
            actor: $actor,
            batchPublicId: is_string($batchPublicId) ? $batchPublicId : null,
            file: $file instanceof UploadedFile ? $file : null,
        );

        return redirect()
            ->route('pengurus.impor.index')
            ->with('success', sprintf(
                'Impor selesai: %d KK (%d warga) dan %d akun KK berhasil dibuat.',
                $committed->batch->households_count,
                $committed->batch->residents_count,
                $committed->batch->households_count,
            ))
            ->with('import_result', [
                'batch_public_id' => $committed->batch->public_id,
                'original_filename' => $committed->batch->original_filename,
                'households_count' => $committed->batch->households_count,
                'residents_count' => $committed->batch->residents_count,
                'accounts_count' => $committed->batch->households_count,
                'credential_download_url' => route('pengurus.impor.credentials', [
                    'token' => $committed->credentialToken,
                ]),
                'credential_expires_at' => $committed->credentialExpiresAt
                    ->setTimezone('Asia/Makassar')
                    ->toIso8601String(),
            ]);
    }

    public function downloadCredentials(
        Request $request,
        string $token,
        DownloadImportCredentials $action,
    ): Response {
        Gate::authorize('import-residents');

        /** @var User $actor */
        $actor = $request->user();

        $download = $action->handle($token, $actor);

        return response($download['bytes'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$download['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $validation
     * @param  array<string, mixed>|null  $importResult
     * @return array<string, mixed>
     */
    private function pageProps(
        User $actor,
        ?array $validation,
        ?array $importResult,
    ): array {
        $now = Date::now();

        $recentBatches = ResidentImportBatch::query()
            ->where('created_by', $actor->getKey())
            ->where('status', ResidentImportBatchStatus::Committed->value)
            ->orderByDesc('committed_at')
            ->limit(10)
            ->get()
            ->map(static function (ResidentImportBatch $batch) use ($now): array {
                if ($batch->credential_downloaded_at !== null) {
                    $credentialStatus = 'diunduh';
                } elseif (
                    $batch->credential_file_path !== null
                    && $batch->credential_expires_at !== null
                    && $batch->credential_expires_at->greaterThan($now)
                ) {
                    $credentialStatus = 'tersedia';
                } else {
                    $credentialStatus = 'kedaluwarsa';
                }

                return [
                    'public_id' => $batch->public_id,
                    'original_filename' => $batch->original_filename,
                    'households_count' => $batch->households_count,
                    'residents_count' => $batch->residents_count,
                    'committed_at' => $batch->committed_at?->setTimezone('Asia/Makassar')->toIso8601String(),
                    'credential_status' => $credentialStatus,
                ];
            })
            ->values()
            ->all();

        return [
            'limits' => [
                'max_file_mb' => (int) (ResidentImportSchema::MAX_FILE_BYTES / (1024 * 1024)),
                'max_rows' => ResidentImportSchema::MAX_ROWS,
                'credential_ttl_minutes' => ResidentImportSchema::TOKEN_TTL_MINUTES,
                'allowed_extensions' => ['xlsx', 'csv'],
            ],
            'columns' => ResidentImportSchema::columns(),
            'template_url' => route('pengurus.impor.template'),
            'validation' => $validation,
            'import_result' => $importResult,
            'recent_batches' => $recentBatches,
        ];
    }
}
