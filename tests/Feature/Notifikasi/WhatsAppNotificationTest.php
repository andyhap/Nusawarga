<?php

use App\Domain\Dokumen\Actions\ApproveDocumentRequest;
use App\Domain\Dokumen\Actions\CancelDocumentRequest;
use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Actions\MarkDocumentPickedUp;
use App\Domain\Dokumen\Actions\MarkDocumentReadyForPickup;
use App\Domain\Dokumen\Actions\PrintDocumentRequest;
use App\Domain\Dokumen\Actions\RejectDocumentRequest;
use App\Domain\Dokumen\Actions\RequestDocumentRevision;
use App\Domain\Dokumen\Actions\ResubmitDocumentRequest;
use App\Domain\Dokumen\Actions\SaveDocumentTemplate;
use App\Domain\Dokumen\Actions\SubmitDocumentRequest;
use App\Domain\Dokumen\Actions\VerifyDocumentRequest;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Notifikasi\Contracts\WhatsAppSender;
use App\Domain\Notifikasi\Data\SendResult;
use App\Domain\Notifikasi\Drivers\LogWhatsAppSender;
use App\Domain\Notifikasi\Enums\WhatsAppMessageStatus;
use App\Domain\Notifikasi\Exceptions\WhatsAppSendException;
use App\Domain\Notifikasi\Jobs\SendWhatsAppMessage;
use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Notifikasi\Services\WhatsAppSenderFactory;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Settings\AppSettings;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function setupNotificationScenario(?string $whatsappNumber = '6281234567890'): array
{
    $household = Household::factory()->create([
        'whatsapp_number' => $whatsappNumber,
    ]);
    $resident = Resident::factory()->create([
        'household_id' => $household->getKey(),
        'full_name' => 'Budi Santoso Dummy',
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
        '<p>Menerangkan {{nama}} untuk {{keperluan}}.</p>',
        $sekretaris,
    );

    $type->refresh();

    return [$household, $resident, $warga, $sekretaris, $ketua, $type];
}

test('WA hanya dipicu untuk Perlu Perbaikan, Ditolak, dan Siap Diambil serta tidak memuat NIK/No. KK', function () {
    Queue::fake();

    [$household, $resident, $warga, $sekretaris, $ketua, $type] = setupNotificationScenario('628125550001');
    app(AppSettings::class)->setMany([
        AppSettings::KEY_PICKUP_INSTRUCTIONS => 'Ambil di rumah Ketua RT pukul 19.00-21.00 WITA.',
    ]);

    $request = app(SubmitDocumentRequest::class)->handle(
        actor: $warga,
        documentType: $type,
        applicantResidentPublicId: $resident->public_id,
        purpose: 'Keperluan administrasi',
    );

    // Diajukan: tidak memicu WA
    expect(WhatsAppMessage::query()->count())->toBe(0);
    Queue::assertNothingPushed();

    // Perlu Perbaikan: memicu WA (catatan dengan 16 digit tersanitasi)
    config()->set('nusawarga.rt_label', 'RT 05 Contoh Dummy');
    $rawNik = $resident->nik;
    $rawKk = $household->kk_number;
    app(RequestDocumentRevision::class)->handle($sekretaris, $request, "Lengkapi alamat untuk NIK {$rawNik}");

    expect(WhatsAppMessage::query()->count())->toBe(1);
    $revisionMsg = WhatsAppMessage::query()->latest('id')->firstOrFail();
    expect($revisionMsg->template_key)->toBe('dokumen.perlu_perbaikan')
        ->and($revisionMsg->status)->toBe(WhatsAppMessageStatus::Queued)
        ->and($revisionMsg->to_number)->toBe('628125550001')
        ->and($revisionMsg->body)->toStartWith('[Nusawarga RT 05 Contoh Dummy] Pengajuan ')
        ->and($revisionMsg->body)->toContain('Surat Keterangan Domisili')
        ->and($revisionMsg->body)->toContain('Budi Santoso Dummy')
        ->and($revisionMsg->body)->toContain('PERLU PERBAIKAN')
        ->and($revisionMsg->body)->not->toContain($rawNik)
        ->and($revisionMsg->body)->not->toContain($rawKk);

    Queue::assertPushedOn('notifications', SendWhatsAppMessage::class, function (SendWhatsAppMessage $job) use ($revisionMsg): bool {
        return $job->whatsappMessageId === $revisionMsg->getKey()
            && $job->tries === 3
            && $job->backoff() === [60, 300, 900];
    });

    // Kirim ulang oleh warga, verifikasi, setujui, cetak: TIDAK memicu WA tambahan
    $request->refresh();
    app(ResubmitDocumentRequest::class)->handle($warga, $request, 'Keperluan administrasi diperbaiki');
    $request->refresh();
    app(VerifyDocumentRequest::class)->handle($sekretaris, $request);
    $request->refresh();
    app(ApproveDocumentRequest::class)->handle($ketua, $request);
    $request->refresh();
    app(PrintDocumentRequest::class)->handle($sekretaris, $request);

    expect(WhatsAppMessage::query()->count())->toBe(1);

    // Siap Diambil: memicu WA dengan pickup_instructions dari app_settings
    $request->refresh();
    app(MarkDocumentReadyForPickup::class)->handle($sekretaris, $request);

    expect(WhatsAppMessage::query()->count())->toBe(2);
    $readyMsg = WhatsAppMessage::query()->latest('id')->firstOrFail();
    expect($readyMsg->template_key)->toBe('dokumen.siap_diambil')
        ->and($readyMsg->body)->toContain('SIAP DIAMBIL')
        ->and($readyMsg->body)->toContain('Ambil di rumah Ketua RT pukul 19.00-21.00 WITA.')
        ->and($readyMsg->body)->not->toContain($rawNik)
        ->and($readyMsg->body)->not->toContain($rawKk);

    // Diambil: TIDAK memicu WA tambahan
    $request->refresh();
    app(MarkDocumentPickedUp::class)->handle($sekretaris, $request);
    expect(WhatsAppMessage::query()->count())->toBe(2);

    // Ditolak: memicu WA
    $request2 = app(SubmitDocumentRequest::class)->handle(
        actor: $warga,
        documentType: $type,
        applicantResidentPublicId: $resident->public_id,
        purpose: 'Pengajuan kedua',
    );
    app(RejectDocumentRequest::class)->handle($sekretaris, $request2, 'Dokumen pendukung belum sesuai');

    expect(WhatsAppMessage::query()->count())->toBe(3);
    $rejectedMsg = WhatsAppMessage::query()->latest('id')->firstOrFail();
    expect($rejectedMsg->template_key)->toBe('dokumen.ditolak')
        ->and($rejectedMsg->body)->toContain('DITOLAK: Dokumen pendukung belum sesuai.')
        ->and($rejectedMsg->body)->not->toContain($rawNik)
        ->and($rejectedMsg->body)->not->toContain($rawKk);

    // Dibatalkan: TIDAK memicu WA tambahan
    $request3 = app(SubmitDocumentRequest::class)->handle(
        actor: $warga,
        documentType: $type,
        applicantResidentPublicId: $resident->public_id,
        purpose: 'Pengajuan ketiga',
    );
    app(CancelDocumentRequest::class)->handle($warga, $request3);
    expect(WhatsAppMessage::query()->count())->toBe(3);
});

test('KK tanpa nomor WA mencatat status failed dengan alasan nomor WA kosong dan tidak mengantrikan job', function () {
    Queue::fake();

    [, $resident, $warga, $sekretaris, , $type] = setupNotificationScenario(null);

    $request = app(SubmitDocumentRequest::class)->handle(
        actor: $warga,
        documentType: $type,
        applicantResidentPublicId: $resident->public_id,
        purpose: 'Keperluan administrasi',
    );

    app(RejectDocumentRequest::class)->handle($sekretaris, $request, 'Data kurang lengkap');

    Queue::assertNothingPushed();

    $msg = WhatsAppMessage::query()->latest('id')->firstOrFail();
    expect($msg->status)->toBe(WhatsAppMessageStatus::Failed)
        ->and($msg->to_number)->toBeNull()
        ->and($msg->attempts)->toBe(0)
        ->and($msg->last_error)->toBe('nomor WA kosong');
});

test('SendWhatsAppMessage menangani sukses, retryable error hingga gagal permanen, dan permanent error 4xx', function () {
    Queue::fake();
    config()->set('nusawarga.whatsapp.api_token', 'rahasia-token-wa-999');

    [$household, $resident, $warga, $sekretaris, , $type] = setupNotificationScenario('628125550002');

    // 1. Sukses via fake sender
    $sentLog = [];
    $successSender = new class($sentLog) implements WhatsAppSender
    {
        /** @param array<int, array{to: string, body: string}> $log */
        public function __construct(public array &$log) {}

        public function send(string $toE164, string $body): SendResult
        {
            $this->log[] = ['to' => $toE164, 'body' => $body];

            return new SendResult('fake-msg-001', 'fake');
        }
    };

    $req1 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Tes sukses');
    app(RejectDocumentRequest::class)->handle($sekretaris, $req1, 'Alasan tes 1');
    $msg1 = WhatsAppMessage::query()->latest('id')->firstOrFail();

    (new SendWhatsAppMessage($msg1->getKey()))->handle($successSender);

    $msg1->refresh();
    expect($msg1->status)->toBe(WhatsAppMessageStatus::Sent)
        ->and($msg1->attempts)->toBe(1)
        ->and($msg1->provider)->toBe('fake')
        ->and($msg1->provider_message_id)->toBe('fake-msg-001')
        ->and($msg1->sent_at)->not->toBeNull()
        ->and($msg1->last_error)->toBeNull()
        ->and($sentLog)->toHaveCount(1);

    // 2. Retryable error (5xx/timeout): retry 2x tetap queued, percobaan ke-3 menjadi failed & kredensial disanitasi
    $retrySender = new class implements WhatsAppSender
    {
        public function send(string $toE164, string $body): SendResult
        {
            throw WhatsAppSendException::retryable('HTTP 503 timeout Bearer rahasia-token-wa-999');
        }
    };

    $req2 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Tes retry');
    app(RejectDocumentRequest::class)->handle($sekretaris, $req2, 'Alasan tes 2');
    $msg2 = WhatsAppMessage::query()->latest('id')->firstOrFail();

    $job2 = new SendWhatsAppMessage($msg2->getKey());

    expect(fn () => $job2->handle($retrySender))->toThrow(WhatsAppSendException::class);
    $msg2->refresh();
    expect($msg2->status)->toBe(WhatsAppMessageStatus::Queued)
        ->and($msg2->attempts)->toBe(1)
        ->and($msg2->last_error)->not->toContain('rahasia-token-wa-999')
        ->and($msg2->last_error)->toContain('[REDACTED]');

    expect(fn () => $job2->handle($retrySender))->toThrow(WhatsAppSendException::class);
    $msg2->refresh();
    expect($msg2->status)->toBe(WhatsAppMessageStatus::Queued)
        ->and($msg2->attempts)->toBe(2);

    // Percobaan ke-3 mencapai batas tries -> langsung failed permanen
    $job2->handle($retrySender);
    $msg2->refresh();
    expect($msg2->status)->toBe(WhatsAppMessageStatus::Failed)
        ->and($msg2->attempts)->toBe(3);

    // 3. Permanent error (4xx): langsung failed pada percobaan pertama tanpa rethrow
    $permanentSender = new class implements WhatsAppSender
    {
        public function send(string $toE164, string $body): SendResult
        {
            throw WhatsAppSendException::permanent('HTTP 400 nomor tujuan tidak terdaftar');
        }
    };

    $req3 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Tes 4xx');
    app(RejectDocumentRequest::class)->handle($sekretaris, $req3, 'Alasan tes 3');
    $msg3 = WhatsAppMessage::query()->latest('id')->firstOrFail();

    (new SendWhatsAppMessage($msg3->getKey()))->handle($permanentSender);
    $msg3->refresh();
    expect($msg3->status)->toBe(WhatsAppMessageStatus::Failed)
        ->and($msg3->attempts)->toBe(1)
        ->and($msg3->last_error)->toBe('HTTP 400 nomor tujuan tidak terdaftar');

    // 4. Factory driver log & penolakan driver tidak dikenal
    config()->set('nusawarga.whatsapp.driver', 'log');
    expect(WhatsAppSenderFactory::fromConfig())->toBeInstanceOf(LogWhatsAppSender::class);

    config()->set('nusawarga.whatsapp.driver', 'provider_belum_ada');
    expect(fn () => WhatsAppSenderFactory::fromConfig())->toThrow(InvalidArgumentException::class);
});

test('pengurus S/K dapat melihat log WA, mengirim ulang pesan gagal, dan W/B ditolak 403', function () {
    Queue::fake();

    [$household, $resident, $warga, $sekretaris, $ketua, $type] = setupNotificationScenario(null);
    $bendahara = User::factory()->bendahara()->create();

    $request = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Keperluan bank');
    app(RejectDocumentRequest::class)->handle($sekretaris, $request, 'Lampiran kurang jelas');

    $failedMsg = WhatsAppMessage::query()->latest('id')->firstOrFail();
    expect($failedMsg->status)->toBe(WhatsAppMessageStatus::Failed);

    // RBAC: W & B ditolak 403
    $this->actingAs($warga)->get(route('pengurus.whatsapp.index'))->assertForbidden();
    $this->actingAs($bendahara)->get(route('pengurus.whatsapp.index'))->assertForbidden();
    $this->actingAs($warga)->post(route('pengurus.whatsapp.resend', $failedMsg))->assertForbidden();
    $this->actingAs($bendahara)->post(route('pengurus.whatsapp.resend', $failedMsg))->assertForbidden();

    // S & K dapat melihat Pengurus/WhatsApp/Index dan nav menyertakan whatsapp.log
    $this->actingAs($sekretaris)
        ->get(route('pengurus.whatsapp.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/WhatsApp/Index')
            ->where('nav.items', fn ($items): bool => in_array('whatsapp.log', $items->all(), true))
            ->where('status_counts.failed', 1)
            ->where('messages.data.0.public_id', $failedMsg->public_id)
            ->where('messages.data.0.status', 'failed')
            ->where('messages.data.0.last_error', 'nomor WA kosong')
            ->where('messages.data.0.can.resend', true)
        );

    // Pengurus/Dokumen/Show juga menampilkan whatsapp_terakhir
    $this->actingAs($ketua)
        ->get(route('pengurus.dokumen.show', $request))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dokumen/Show')
            ->where('pengajuan.whatsapp_terakhir.public_id', $failedMsg->public_id)
            ->where('pengajuan.whatsapp_terakhir.status', 'failed')
            ->where('pengajuan.whatsapp_terakhir.can.resend', true)
        );

    // KK masih tanpa nomor WA: kirim ulang ditolak sebelum antre, tanpa baris baru maupun audit
    $countBefore = WhatsAppMessage::query()->count();

    $this->actingAs($ketua)
        ->from(route('pengurus.whatsapp.index'))
        ->post(route('pengurus.whatsapp.resend', $failedMsg))
        ->assertRedirect(route('pengurus.whatsapp.index'))
        ->assertSessionHasErrors(['whatsapp_number' => 'Isi nomor WhatsApp KK terlebih dahulu.']);

    expect(WhatsAppMessage::query()->count())->toBe($countBefore)
        ->and(AuditLog::query()->where('action', 'whatsapp.resent')->exists())->toBeFalse();
    Queue::assertNothingPushed();

    // Setelah nomor WA KK dilengkapi, kirim ulang membuat baris baru dengan resent_from_id & audit log
    $household->whatsapp_number = '628125559999';
    $household->save();

    $this->actingAs($ketua)
        ->post(route('pengurus.whatsapp.resend', $failedMsg))
        ->assertRedirect()
        ->assertSessionHas('success');

    $resent = WhatsAppMessage::query()->latest('id')->firstOrFail();
    expect($resent->getKey())->not->toBe($failedMsg->getKey())
        ->and($resent->resent_from_id)->toBe($failedMsg->getKey())
        ->and($resent->to_number)->toBe('628125559999')
        ->and($resent->body)->toBe($failedMsg->body)
        ->and($resent->status)->toBe(WhatsAppMessageStatus::Queued);

    Queue::assertPushedOn('notifications', SendWhatsAppMessage::class, fn (SendWhatsAppMessage $job): bool => $job->whatsappMessageId === $resent->getKey());

    expect(AuditLog::query()
        ->where('action', 'whatsapp.resent')
        ->where('subject_id', $resent->getKey())
        ->exists())->toBeTrue();

    // Pesan yang bukan failed (queued) ditolak kirim ulang (403 dari Policy)
    $this->actingAs($sekretaris)
        ->post(route('pengurus.whatsapp.resend', $resent))
        ->assertForbidden();
});
