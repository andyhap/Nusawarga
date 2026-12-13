<?php

namespace App\Domain\Dokumen\Actions;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Html\HtmlSanitizer;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

final class CreateDocumentType
{
    public function __construct(
        private readonly HtmlSanitizer $htmlSanitizer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *   code: string,
     *   name: string,
     *   description?: string|null,
     *   attachment_policy: AttachmentPolicy|string,
     *   is_active?: bool,
     *   body_html?: string|null
     * }  $data
     */
    public function execute(array $data, User $actor): DocumentType
    {
        return DB::transaction(function () use ($data, $actor): DocumentType {
            $attachmentPolicy = $data['attachment_policy'] instanceof AttachmentPolicy
                ? $data['attachment_policy']
                : AttachmentPolicy::from($data['attachment_policy']);

            $code = strtoupper(trim($data['code']));
            $name = trim($data['name']);
            $description = isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null;

            $documentType = DocumentType::query()->create([
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'attachment_policy' => $attachmentPolicy,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $initialHtml = isset($data['body_html']) && trim($data['body_html']) !== ''
                ? $this->htmlSanitizer->sanitize($data['body_html'])
                : $this->htmlSanitizer->sanitize($this->defaultBodyHtml($name));

            $template = DocumentTemplate::query()->create([
                'document_type_id' => $documentType->id,
                'version' => 1,
                'body_html' => $initialHtml,
                'field_snapshot' => [],
                'created_by' => $actor->getKey(),
                'created_at' => Date::now(),
            ]);

            $documentType->update([
                'current_template_id' => $template->id,
            ]);

            $documentType->load(['currentTemplate', 'fields']);

            $this->auditLogger->log(
                action: 'document_type.created',
                subject: $documentType,
                before: null,
                after: $documentType->toAuditArray(),
                actor: $actor,
            );

            return $documentType;
        });
    }

    private function defaultBodyHtml(string $name): string
    {
        $escapedName = e($name);
        $escapedRtLabel = e((string) config('nusawarga.rt_label'));

        return "<h3 style=\"text-align:center;\"><strong>{$escapedName}</strong></h3>"
            ."<p>Yang bertanda tangan di bawah ini, Ketua {$escapedRtLabel}, menerangkan bahwa:</p>"
            .'<table>'
            .'<tr><td>Nama</td><td>: {{nama}}</td></tr>'
            .'<tr><td>NIK</td><td>: {{nik}}</td></tr>'
            .'<tr><td>Tempat/Tanggal Lahir</td><td>: {{ttl}}</td></tr>'
            .'<tr><td>Jenis Kelamin</td><td>: {{jenis_kelamin}}</td></tr>'
            .'<tr><td>Agama</td><td>: {{agama}}</td></tr>'
            .'<tr><td>Pekerjaan</td><td>: {{pekerjaan}}</td></tr>'
            .'<tr><td>Alamat</td><td>: {{alamat}}</td></tr>'
            .'</table>'
            .'<p>Adalah benar warga kami yang mengajukan permohonan untuk keperluan: <strong>{{keperluan}}</strong>.</p>'
            .'<p>Demikian surat ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>';
    }
}
