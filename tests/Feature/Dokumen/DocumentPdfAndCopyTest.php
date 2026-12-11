<?php

use App\Domain\Dokumen\Actions\ApproveDocumentRequest;
use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Actions\SaveDocumentTemplate;
use App\Domain\Dokumen\Actions\SubmitDocumentRequest;
use App\Domain\Dokumen\Actions\VerifyDocumentRequest;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Services\DocumentPdfRenderer;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

function setupPdfScenario(): array
{
    $household = Household::factory()->create();
    $resident = Resident::factory()->create([
        'household_id' => $household->getKey(),
        'full_name' => 'Ahmad Snapshot Asli',
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
        'status' => ResidentStatus::Aktif,
    ]);
    $warga = User::factory()->warga()->create([
        'household_id' => $household->getKey(),
    ]);
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();

    $type = app(CreateDocumentType::class)->execute([
        'code' => 'DOM',
        'name' => 'Surat Keterangan Domisili',
        'description' => 'Keterangan domisili warga.',
        'attachment_policy' => AttachmentPolicy::None,
        'is_active' => true,
    ], $sekretaris);

    app(SaveDocumentTemplate::class)->execute(
        $type,
        '<p>TEMPLAT-V1: Menerangkan {{nama}} (NIK {{nik}}) untuk {{keperluan}} dengan nomor {{nomor_surat}}.</p>',
        $sekretaris,
    );

    $type->refresh();

    $request = app(SubmitDocumentRequest::class)->handle(
        actor: $warga,
        documentType: $type,
        applicantResidentPublicId: $resident->public_id,
        purpose: 'Administrasi perbankan',
    );

    return [$household, $resident, $warga, $sekretaris, $ketua, $type, $request];
}

test('sekretaris dapat mencetak dan mencetak ulang PDF resmi; isi memakai snapshot dan versi templat terkunci', function () {
    Event::fake([DocumentRequestStatusChanged::class]);

    [, $resident, $warga, $sekretaris, $ketua, $type, $request] = setupPdfScenario();
    $bendahara = User::factory()->bendahara()->create();

    // Sebelum disetujui, cetak PDF ditolak (422)
    $this->actingAs($sekretaris)
        ->get(route('pengurus.dokumen.print', $request))
        ->assertSessionHasErrors('status');

    app(VerifyDocumentRequest::class)->handle($sekretaris, $request);
    $approved = app(ApproveDocumentRequest::class)->handle($ketua, $request);

    // Warga, Bendahara, dan Ketua (tanpa peran Sekretaris) tidak bisa mengunduh PDF resmi
    $this->actingAs($warga)->get(route('pengurus.dokumen.print', $approved))->assertForbidden();
    $this->actingAs($bendahara)->get(route('pengurus.dokumen.print', $approved))->assertForbidden();
    $this->actingAs($ketua)->get(route('pengurus.dokumen.print', $approved))->assertForbidden();

    // Kontrak can.print & can.preview saat disetujui
    $this->actingAs($sekretaris)
        ->get(route('pengurus.dokumen.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dokumen/Show')
            ->where('can.print', true)
            ->where('can.preview', true)
        );

    $originalName = $resident->full_name;
    $originalNik = $resident->nik;
    $lockedTemplateId = $type->current_template_id;

    // Cetak pertama oleh Sekretaris
    $firstPrint = $this->actingAs($sekretaris)
        ->get(route('pengurus.dokumen.print', $approved));

    $firstPrint->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($firstPrint->getContent())->toStartWith('%PDF-');

    $approved->refresh();
    expect($approved->status)->toBe(DocumentRequestStatus::Dicetak)
        ->and($approved->template_id)->toBe($lockedTemplateId)
        ->and($approved->printed_count)->toBe(1)
        ->and($approved->logs()->where('action', DocumentRequestLogAction::Cetak->value)->count())->toBe(1);

    Event::assertDispatched(DocumentRequestStatusChanged::class, static fn (DocumentRequestStatusChanged $e): bool => $e->documentRequestId === $approved->getKey()
        && $e->action === DocumentRequestLogAction::Cetak
        && $e->toStatus === DocumentRequestStatus::Dicetak);

    // Ubah data warga DAN simpan templat baru setelah surat dicetak
    $resident->update(['full_name' => 'Nama Baru Yang Berubah']);
    app(SaveDocumentTemplate::class)->execute(
        $type,
        '<p>TEMPLAT-V2-BARU: {{nama}}</p>',
        $sekretaris,
    );

    // Pastikan HTML yang dirender memakai snapshot lama dan templat versi terkunci (v1)
    $renderedHtml = app(DocumentPdfRenderer::class)->renderHtml(
        $approved->fresh(['template', 'documentType', 'approver']),
        $approved->template,
        isPreview: false,
    );

    expect($renderedHtml)
        ->toContain('TEMPLAT-V1:')
        ->toContain($originalName)
        ->toContain($originalNik)
        ->toContain('signature-block')
        ->not->toContain('Nama Baru Yang Berubah')
        ->not->toContain('TEMPLAT-V2-BARU')
        ->not->toContain('BUKAN DOKUMEN RESMI');

    // Cetak ulang menambah printed_count & log cetak_ulang tanpa mengubah status atau template_id
    $reprint = $this->actingAs($sekretaris)
        ->get(route('pengurus.dokumen.print', $approved));

    $reprint->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($reprint->getContent())->toStartWith('%PDF-');

    $approved->refresh();
    expect($approved->status)->toBe(DocumentRequestStatus::Dicetak)
        ->and($approved->template_id)->toBe($lockedTemplateId)
        ->and($approved->printed_count)->toBe(2)
        ->and($approved->logs()->where('action', DocumentRequestLogAction::CetakUlang->value)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'document_request.printed')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'document_request.reprinted')->count())->toBe(1);
});

test('pratinjau ber-watermark hanya tersedia mulai status disetujui, tanpa blok TTD, dan tercatat di audit', function () {
    [, , $warga, $sekretaris, $ketua, $type, $request] = setupPdfScenario();
    $bendahara = User::factory()->bendahara()->create();
    $otherHousehold = Household::factory()->create();
    $wargaLain = User::factory()->warga()->create(['household_id' => $otherHousehold->getKey()]);

    // Sebelum disetujui: ditolak 403 & can.preview = false
    $this->actingAs($warga)
        ->get(route('dokumen.show', $request))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Show')
            ->where('can.preview', false)
            ->where('can.request_copy', false)
        );

    $this->actingAs($warga)->get(route('dokumen.preview', $request))->assertForbidden();

    app(VerifyDocumentRequest::class)->handle($sekretaris, $request);
    $approved = app(ApproveDocumentRequest::class)->handle($ketua, $request);

    // Setelah disetujui: can.preview = true, can.request_copy masih false (butuh minimal dicetak)
    $this->actingAs($warga)
        ->get(route('dokumen.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Show')
            ->where('can.preview', true)
            ->where('can.request_copy', false)
        );

    // Warga pemilik, Sekretaris, dan Ketua dapat melihat pratinjau
    $wargaPreview = $this->actingAs($warga)->get(route('dokumen.preview', $approved));
    $wargaPreview->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($wargaPreview->getContent())->toStartWith('%PDF-');

    $this->actingAs($sekretaris)->get(route('dokumen.preview', $approved))->assertOk();
    $this->actingAs($ketua)->get(route('dokumen.preview', $approved))->assertOk();

    // KK lain dan Bendahara mendapat 404
    $this->actingAs($wargaLain)->get(route('dokumen.preview', $approved))->assertNotFound();
    $this->actingAs($bendahara)->get(route('dokumen.preview', $approved))->assertNotFound();

    // Tidak mengubah printed_count maupun status, tercatat di audit
    $approved->refresh();
    expect($approved->status)->toBe(DocumentRequestStatus::Disetujui)
        ->and($approved->printed_count)->toBe(0)
        ->and(AuditLog::query()->where('action', 'document_request.previewed')->count())->toBe(3);

    // Verifikasi HTML pratinjau memuat watermark dan tanpa blok tanda tangan
    $previewHtml = app(DocumentPdfRenderer::class)->renderHtml(
        $approved->fresh(['documentType', 'approver']),
        $type->currentTemplate,
        isPreview: true,
    );

    expect($previewHtml)
        ->toContain('BUKAN DOKUMEN RESMI')
        ->toContain('Pratinjau &mdash; bukan dokumen resmi')
        ->not->toContain('<div class="signature-block">');
});

test('permintaan salinan hanya dari status minimal dicetak milik KK sendiri dan memakai nomor + templat surat asal', function () {
    [, , $warga, $sekretaris, $ketua, $type, $request] = setupPdfScenario();
    $otherHousehold = Household::factory()->create();
    $wargaLain = User::factory()->warga()->create(['household_id' => $otherHousehold->getKey()]);

    app(VerifyDocumentRequest::class)->handle($sekretaris, $request);
    $approved = app(ApproveDocumentRequest::class)->handle($ketua, $request);

    // Belum dicetak -> permintaan salinan ditolak (422)
    $this->actingAs($warga)
        ->post(route('dokumen.copy', $approved), ['purpose' => 'Salinan arsip'])
        ->assertSessionHasErrors('status');

    // Cetak surat asal (mengunci template_id versi v1)
    $this->actingAs($sekretaris)->get(route('pengurus.dokumen.print', $approved))->assertOk();
    $approved->refresh();
    $sourceTemplateId = $approved->template_id;

    // Setelah dicetak, can.request_copy = true
    $this->actingAs($warga)
        ->get(route('dokumen.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Show')
            ->where('can.request_copy', true)
        );

    // Warga KK lain ditolak 404
    $this->actingAs($wargaLain)
        ->post(route('dokumen.copy', $approved), ['purpose' => 'Salinan ilegal'])
        ->assertNotFound();

    // Warga pemilik mengajukan salinan
    $copyResponse = $this->actingAs($warga)
        ->post(route('dokumen.copy', $approved), ['purpose' => 'Salinan untuk arsip kantor']);

    $copy = DocumentRequest::query()
        ->where('kind', DocumentRequestKind::Salinan->value)
        ->firstOrFail();

    $copyResponse->assertRedirect(route('dokumen.show', $copy));
    expect($copy->source_request_id)->toBe($approved->getKey())
        ->and($copy->status)->toBe(DocumentRequestStatus::Diajukan)
        ->and($copy->letter_number)->toBeNull();

    // Perbarui templat jenis surat ke versi baru sebelum salinan dicetak
    app(SaveDocumentTemplate::class)->execute(
        $type,
        '<p>TEMPLAT-BARU-TIDAK-DIPAKAI-SALINAN: {{nama}}</p>',
        $sekretaris,
    );

    // Alur verifikasi -> setujui -> cetak untuk salinan
    app(VerifyDocumentRequest::class)->handle($sekretaris, $copy);
    app(ApproveDocumentRequest::class)->handle($ketua, $copy);

    $this->actingAs($sekretaris)
        ->get(route('pengurus.dokumen.print', $copy))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $copy->refresh();
    expect($copy->status)->toBe(DocumentRequestStatus::Dicetak)
        ->and($copy->letter_number)->toBe($approved->letter_number)
        ->and($copy->template_id)->toBe($sourceTemplateId);
});
