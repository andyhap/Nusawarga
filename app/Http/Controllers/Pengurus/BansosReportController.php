<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Bansos\Services\BansosReportPdfRenderer;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;

class BansosReportController extends Controller
{
    public function download(
        Request $request,
        BansosReportPdfRenderer $renderer,
    ): HttpResponse {
        Gate::authorize('downloadReport', BansosProgram::class);

        /** @var User $actor */
        $actor = $request->user();

        $programPublicId = is_string($request->query('program')) ? trim($request->query('program')) : '';
        $program = null;

        if ($programPublicId !== '') {
            $program = BansosProgram::query()
                ->where('public_id', $programPublicId)
                ->firstOrFail();
        }

        $statusQuery = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $status = null;

        if ($statusQuery !== '' && $statusQuery !== 'semua') {
            $status = BansosStatus::tryFrom($statusQuery);

            if ($status === null) {
                abort(422, 'Filter status kelayakan bansos tidak valid.');
            }
        }

        $result = $renderer->renderPdf($program, $status, $actor);

        return response($result['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$result['filename'].'"',
            'Content-Length' => (string) strlen($result['pdf']),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
