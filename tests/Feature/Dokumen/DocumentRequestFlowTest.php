<?php

use App\Domain\Dokumen\Actions\ApproveDocumentRequest;
use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Actions\SubmitDocumentRequest;
use App\Domain\Dokumen\Actions\SyncDocumentTypeFields;
use App\Domain\Dokumen\Actions\VerifyDocumentRequest;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Enums\DocumentRequestKind;
use App\Domain\Dokumen\Enums\DocumentRequestLogAction;
use App\Domain\Dokumen\Enums\DocumentRequestStatus;
use App\Domain\Dokumen\Events\DocumentRequestStatusChanged;
use App\Domain\Dokumen\Models\DocumentAttachment;
use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function createHouseholdWithAccountAndResident(string $usernamePrefix = 'kk'): array
{
    $household = Household::factory()->create();
    $resident = Resident::factory()->create([
        'household_id' => $household->getKey(),
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
        'status' => ResidentStatus::Aktif,
    ]);
    $user = User::factory()->warga()->create([
        'household_id' => $household->getKey(),
        'username' => $usernamePrefix.'_'.strtolower(substr((string) $household->public_id, -6)),
    ]);

    return [$household, $resident, $user];
}

function createDocTypeForFlow(
    ?User $actor = null,
    string $code = 'DOM',
    AttachmentPolicy $attachmentPolicy = AttachmentPolicy::Optional,
    bool $withFields = true,
): DocumentType {
    $owner = $actor ?? User::factory()->sekretaris()->create();

    $type = app(CreateDocumentType::class)->execute([
        'code' => $code,
        'name' => 'Surat Keterangan '.$code,
        'description' => 'Deskripsi '.$code,
        'attachment_policy' => $attachmentPolicy,
        'is_active' => true,
    ], $owner);

    if ($withFields) {
        app(SyncDocumentTypeFields::class)->execute($type, [
            [
                'key' => 'nama_usaha',
                'label' => 'Nama Usaha',
                'input_type' => 'text',
                'options' => null,
                'is_required' => true,
                'max_length' => 80,
                'sort_order' => 1,
            ],
            [
                'key' => 'kategori',
                'label' => 'Kategori',
                'input_type' => 'select',
                'options' => ['Mikro', 'Kecil'],
                'is_required' => true,
                'max_length' => null,
                'sort_order' => 2,
            ],
            [
                'key' => 'mulai_tanggal',
                'label' => 'Mulai Tanggal',
                'input_type' => 'date',
                'options' => null,
                'is_required' => false,
                'max_length' => null,
                'sort_order' => 3,
            ],
            [
                'key' => 'jumlah_karyawan',
                'label' => 'Jumlah Karyawan',
                'input_type' => 'number',
                'options' => null,
                'is_required' => false,
                'max_length' => null,
                'sort_order' => 4,
            ],
        ], $owner);
    }

    return $type->fresh(['fields']);
}

function fakeValidPdfUpload(string $name = 'syarat.pdf'): UploadedFile
{
    $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

    return UploadedFile::fake()->createWithContent($name, $pdfContent);
}

test('warga dapat mengajukan surat dengan field dinamis dan lampiran terenkripsi, serta mengunduhnya', function () {
    Storage::fake('local');
    Event::fake([DocumentRequestStatusChanged::class]);

    [$household, $resident, $warga] = createHouseholdWithAccountAndResident('warga1');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $bendahara = User::factory()->bendahara()->create();
    [, , $wargaLain] = createHouseholdWithAccountAndResident('warga2');

    $type = createDocTypeForFlow($sekretaris, 'SKU', AttachmentPolicy::Required);

    $this->actingAs($warga)
        ->get(route('dokumen.create', $type))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Create')
            ->where('document_type.code', 'SKU')
            ->has('fields', 4)
            ->has('applicants', 1)
            ->where('applicants.0.nik.last4', $resident->nik_last4)
            ->where('can.submit', true)
        );

    $response = $this->actingAs($warga)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => $type->public_id,
            'applicant_resident_public_id' => $resident->public_id,
            'purpose' => 'Pengajuan kredit usaha rakyat',
            'field_values' => [
                'nama_usaha' => 'Warung Sejahtera',
                'kategori' => 'Mikro',
                'mulai_tanggal' => '2025-01-15',
                'jumlah_karyawan' => '3',
                'field_liar' => 'diabaikan',
            ],
            'attachments' => [fakeValidPdfUpload('surat-pengantar.pdf')],
        ]);

    $docRequest = DocumentRequest::query()->firstOrFail();
    $response->assertRedirect(route('dokumen.show', $docRequest));

    expect($docRequest->status)->toBe(DocumentRequestStatus::Diajukan)
        ->and($docRequest->field_values)->toEqual([
            'nama_usaha' => 'Warung Sejahtera',
            'kategori' => 'Mikro',
            'mulai_tanggal' => '2025-01-15',
            'jumlah_karyawan' => '3',
        ])
        ->and($docRequest->attachments()->count())->toBe(1);

    $attachment = $docRequest->attachments()->firstOrFail();
    $rawStored = Storage::disk('local')->get($attachment->path);
    expect($attachment->is_encrypted)->toBeTrue()
        ->and($rawStored)->not->toContain('%PDF-1.4');

    Event::assertDispatched(DocumentRequestStatusChanged::class, static fn (DocumentRequestStatusChanged $event): bool => $event->documentRequestId === $docRequest->getKey()
        && $event->action === DocumentRequestLogAction::Diajukan
        && $event->toStatus === DocumentRequestStatus::Diajukan);

    $downloadUrl = route('files.show', ['module' => 'lampiran', 'publicId' => $attachment->public_id]);

    $this->actingAs($warga)->get($downloadUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($sekretaris)->get($downloadUrl)->assertOk();
    $this->actingAs($ketua)->get($downloadUrl)->assertOk();
    $this->actingAs($wargaLain)->get($downloadUrl)->assertNotFound();
    $this->actingAs($bendahara)->get($downloadUrl)->assertNotFound();

    expect(AuditLog::query()->where('action', 'document_attachment.downloaded')->count())->toBe(3);
});

test('validasi pengajuan menolak pemohon KK lain, anggota nonaktif, field tidak valid, dan kebijakan lampiran', function () {
    Storage::fake('local');

    [$household1, $resident1, $warga1] = createHouseholdWithAccountAndResident('val1');
    [$household2, $resident2] = createHouseholdWithAccountAndResident('val2');
    $inactiveResident = Resident::factory()->create([
        'household_id' => $household1->getKey(),
        'family_relationship' => FamilyRelationship::Anak,
        'status' => ResidentStatus::Pindah,
    ]);

    $typeRequired = createDocTypeForFlow(code: 'REQ', attachmentPolicy: AttachmentPolicy::Required);
    $typeNone = createDocTypeForFlow(code: 'NON', attachmentPolicy: AttachmentPolicy::None, withFields: false);

    // Format ULID pemohon & jenis surat tidak valid memakai pesan bahasa Indonesia tanpa nama atribut mentah
    $this->actingAs($warga1)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => 'pendek',
            'applicant_resident_public_id' => 'bukan-ulid',
            'purpose' => 'Keperluan uji',
        ])
        ->assertSessionHasErrors([
            'document_type_public_id' => 'Jenis surat tidak valid.',
            'applicant_resident_public_id' => 'Pemohon tidak valid.',
        ]);

    // Pemohon KK lain ditolak
    $this->actingAs($warga1)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => $typeNone->public_id,
            'applicant_resident_public_id' => $resident2->public_id,
            'purpose' => 'Keperluan uji',
        ])
        ->assertSessionHasErrors('applicant_resident_public_id');

    // Anggota tidak aktif ditolak
    $this->actingAs($warga1)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => $typeNone->public_id,
            'applicant_resident_public_id' => $inactiveResident->public_id,
            'purpose' => 'Keperluan uji',
        ])
        ->assertSessionHasErrors('applicant_resident_public_id');

    // Kebijakan none menolak lampiran
    $this->actingAs($warga1)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => $typeNone->public_id,
            'applicant_resident_public_id' => $resident1->public_id,
            'purpose' => 'Keperluan uji',
            'attachments' => [fakeValidPdfUpload()],
        ])
        ->assertSessionHasErrors('attachments');

    // Field dinamis tidak valid & lampiran wajib kosong
    $this->actingAs($warga1)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => $typeRequired->public_id,
            'applicant_resident_public_id' => $resident1->public_id,
            'purpose' => 'Keperluan uji',
            'field_values' => [
                'nama_usaha' => '',
                'kategori' => 'TidakAda',
                'mulai_tanggal' => '12-12-2026',
                'jumlah_karyawan' => 'bukan-angka',
            ],
        ])
        ->assertSessionHasErrors([
            'field_values.nama_usaha',
            'field_values.kategori',
            'field_values.mulai_tanggal',
            'field_values.jumlah_karyawan',
        ]);

    // Field valid tetapi lampiran wajib tidak diunggah
    $this->actingAs($warga1)
        ->post(route('dokumen.store'), [
            'document_type_public_id' => $typeRequired->public_id,
            'applicant_resident_public_id' => $resident1->public_id,
            'purpose' => 'Keperluan uji',
            'field_values' => [
                'nama_usaha' => 'Toko Uji',
                'kategori' => 'Mikro',
            ],
        ])
        ->assertSessionHasErrors('attachments');
});

test('alur lengkap: ajukan -> perlu perbaikan -> kirim ulang -> verifikasi -> setujui (snapshot + nomor) -> dicetak -> siap diambil -> diambil + diteruskan RW', function () {
    Storage::fake('local');
    Event::fake([DocumentRequestStatusChanged::class]);

    [$household, $resident, $warga] = createHouseholdWithAccountAndResident('flow');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $type = createDocTypeForFlow($sekretaris, 'DOM', AttachmentPolicy::Optional);

    $docRequest = app(SubmitDocumentRequest::class)->handle(
        actor: $warga,
        documentType: $type,
        applicantResidentPublicId: $resident->public_id,
        purpose: 'Keperluan awal',
        fieldValues: ['nama_usaha' => 'Usaha Awal', 'kategori' => 'Mikro'],
        attachments: [fakeValidPdfUpload('awal.pdf')],
    );

    // Perlu perbaikan wajib catatan
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.revision', $docRequest), ['note' => ''])
        ->assertSessionHasErrors('note');

    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.revision', $docRequest), [
            'note' => 'Mohon lengkapi nama usaha sesuai KTP.',
        ])
        ->assertRedirect(route('pengurus.dokumen.show', $docRequest));

    $docRequest->refresh();
    expect($docRequest->status)->toBe(DocumentRequestStatus::PerluPerbaikan)
        ->and($docRequest->status_note)->toBe('Mohon lengkapi nama usaha sesuai KTP.');

    // Warga melihat form_schema dan can.resubmit = true saat perlu_perbaikan
    $this->actingAs($warga)
        ->get(route('dokumen.show', $docRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Show')
            ->where('pengajuan.status', 'perlu_perbaikan')
            ->where('pengajuan.status_note', 'Mohon lengkapi nama usaha sesuai KTP.')
            ->where('can.resubmit', true)
            ->where('can.cancel', true)
            ->has('form_schema.fields', 4)
            ->where('pengajuan.timeline.1.actor_label', 'Sekretaris')
        );

    $oldAttachment = $docRequest->attachments()->firstOrFail();

    // Warga kirim ulang dengan lampiran baru & hapus lampiran lama
    $this->actingAs($warga)
        ->put(route('dokumen.update', $docRequest), [
            'purpose' => 'Keperluan diperbarui',
            'field_values' => [
                'nama_usaha' => 'Usaha Lengkap',
                'kategori' => 'Kecil',
            ],
            'remove_attachment_ids' => [$oldAttachment->public_id],
            'attachments' => [fakeValidPdfUpload('baru.pdf')],
        ])
        ->assertRedirect(route('dokumen.show', $docRequest));

    $docRequest->refresh();
    expect($docRequest->status)->toBe(DocumentRequestStatus::Diajukan)
        ->and($docRequest->status_note)->toBeNull()
        ->and($docRequest->purpose)->toBe('Keperluan diperbarui')
        ->and($docRequest->attachments()->count())->toBe(1)
        ->and(DocumentAttachment::query()->whereKey($oldAttachment->getKey())->exists())->toBeFalse();

    // Sekretaris verifikasi
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.verify', $docRequest))
        ->assertRedirect(route('pengurus.dokumen.show', $docRequest));

    expect($docRequest->fresh()->status)->toBe(DocumentRequestStatus::Diverifikasi);

    // Ketua setujui -> nomor surat + applicant_snapshot terenkripsi
    $originalFullName = $resident->full_name;
    $originalNik = $resident->nik;

    $this->actingAs($ketua)
        ->post(route('pengurus.dokumen.approve', $docRequest))
        ->assertRedirect(route('pengurus.dokumen.show', $docRequest));

    $docRequest->refresh();
    expect($docRequest->status)->toBe(DocumentRequestStatus::Disetujui)
        ->and($docRequest->letter_year)->toBe((int) Date::now('Asia/Makassar')->format('Y'))
        ->and($docRequest->letter_sequence)->toBe(1)
        ->and($docRequest->letter_number)->toContain('001/DOM/RT66/')
        ->and($docRequest->approved_by)->toBe($ketua->getKey())
        ->and($docRequest->approved_at)->not->toBeNull()
        ->and($docRequest->applicant_snapshot)->toBeArray()
        ->and($docRequest->applicant_snapshot['full_name'])->toBe($originalFullName)
        ->and($docRequest->applicant_snapshot['nik_encrypted'])->not->toBe($originalNik)
        ->and(app(FieldEncrypter::class)->decrypt($docRequest->applicant_snapshot['nik_encrypted']))->toBe($originalNik);

    // Perubahan data penduduk setelah disetujui tidak mengubah snapshot surat
    $resident->update(['full_name' => 'Nama Baru Setelah Disetujui']);

    $this->actingAs($ketua)
        ->get(route('pengurus.dokumen.show', $docRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dokumen/Show')
            ->where('pengajuan.pemohon.from_snapshot', true)
            ->where('pengajuan.pemohon.nama', $originalFullName)
            ->where('pengajuan.pemohon.nik.last4', $resident->nik_last4)
        );

    // Simulasi status dicetak (BE-22 akan mengisi ini saat cetak PDF)
    $docRequest->update(['status' => DocumentRequestStatus::Dicetak, 'printed_count' => 1]);

    // Tandai diteruskan RW (tidak mengubah status)
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.forwarded-rw', $docRequest), [
            'note' => 'Diteruskan ke RW 05 untuk pengesahan lanjut.',
        ])
        ->assertRedirect(route('pengurus.dokumen.show', $docRequest));

    $docRequest->refresh();
    expect($docRequest->status)->toBe(DocumentRequestStatus::Dicetak)
        ->and($docRequest->forwarded_to_rw_at)->not->toBeNull()
        ->and($docRequest->forwarded_note)->toBe('Diteruskan ke RW 05 untuk pengesahan lanjut.');

    // Tandai siap diambil
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.ready', $docRequest))
        ->assertRedirect(route('pengurus.dokumen.show', $docRequest));

    expect($docRequest->fresh()->status)->toBe(DocumentRequestStatus::SiapDiambil);

    // Warga melihat pickup_instructions saat siap_diambil
    $this->actingAs($warga)
        ->get(route('dokumen.show', $docRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Show')
            ->where('pengajuan.status', 'siap_diambil')
            ->where('pengajuan.pickup_instructions', fn (mixed $v): bool => is_string($v) && $v !== '')
            ->where('can.cancel', false)
            ->where('can.resubmit', false)
        );

    // Tandai diambil
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.picked-up', $docRequest))
        ->assertRedirect(route('pengurus.dokumen.show', $docRequest));

    expect($docRequest->fresh()->status)->toBe(DocumentRequestStatus::Diambil);
});

test('penolakan wajib alasan dan mengikuti tahap peran (Sekretaris saat diajukan, Ketua saat diverifikasi)', function () {
    [, $resident, $warga] = createHouseholdWithAccountAndResident('rej');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $type = createDocTypeForFlow($sekretaris, 'SKU', AttachmentPolicy::None, withFields: false);

    $req1 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Keperluan 1');

    // Ketua tidak boleh menolak pada tahap diajukan
    $this->actingAs($ketua)
        ->post(route('pengurus.dokumen.reject', $req1), ['note' => 'Ditolak Ketua'])
        ->assertForbidden();

    // Sekretaris wajib mengisi alasan
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.reject', $req1), ['note' => ''])
        ->assertSessionHasErrors('note');

    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.reject', $req1), ['note' => 'Berkas tidak sesuai.'])
        ->assertRedirect(route('pengurus.dokumen.show', $req1));

    expect($req1->fresh()->status)->toBe(DocumentRequestStatus::Ditolak)
        ->and($req1->fresh()->status_note)->toBe('Berkas tidak sesuai.');

    // Pengajuan kedua diverifikasi Sekretaris -> hanya Ketua yang boleh menolak
    $req2 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Keperluan 2');
    app(VerifyDocumentRequest::class)->handle($sekretaris, $req2);

    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.reject', $req2), ['note' => 'Sekretaris coba tolak'])
        ->assertForbidden();

    $this->actingAs($ketua)
        ->post(route('pengurus.dokumen.reject', $req2), ['note' => 'Belum memenuhi syarat RT.'])
        ->assertRedirect(route('pengurus.dokumen.show', $req2));

    expect($req2->fresh()->status)->toBe(DocumentRequestStatus::Ditolak)
        ->and($req2->fresh()->status_note)->toBe('Belum memenuhi syarat RT.');
});

test('transisi di luar state machine ditolak dan pembatalan warga hanya untuk status yang diizinkan', function () {
    [, $resident, $warga] = createHouseholdWithAccountAndResident('state');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $type = createDocTypeForFlow($sekretaris, 'SPG', AttachmentPolicy::None, withFields: false);

    $req = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Keperluan uji');

    // Ketua tidak boleh langsung setujui dari diajukan
    $this->actingAs($ketua)
        ->post(route('pengurus.dokumen.approve', $req))
        ->assertSessionHasErrors('status');

    // Sekretaris tidak boleh tandai siap_diambil / diambil / diteruskan_rw dari diajukan
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.ready', $req))
        ->assertSessionHasErrors('status');
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.picked-up', $req))
        ->assertSessionHasErrors('status');
    $this->actingAs($sekretaris)
        ->post(route('pengurus.dokumen.forwarded-rw', $req))
        ->assertSessionHasErrors('status');

    // Warga dapat membatalkan dari diverifikasi
    app(VerifyDocumentRequest::class)->handle($sekretaris, $req);
    $this->actingAs($warga)
        ->post(route('dokumen.cancel', $req))
        ->assertRedirect(route('dokumen.show', $req));

    expect($req->fresh()->status)->toBe(DocumentRequestStatus::Dibatalkan);

    // Setelah dibatalkan, tidak bisa diverifikasi atau disetujui
    $this->actingAs($ketua)
        ->post(route('pengurus.dokumen.approve', $req))
        ->assertSessionHasErrors('status');

    // Pengajuan yang sudah disetujui tidak bisa dibatalkan warga
    $reqApproved = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Keperluan disetujui');
    app(VerifyDocumentRequest::class)->handle($sekretaris, $reqApproved);
    app(ApproveDocumentRequest::class)->handle($ketua, $reqApproved);

    $this->actingAs($warga)
        ->post(route('dokumen.cancel', $reqApproved))
        ->assertSessionHasErrors('status');
});

test('nomor surat unik berurutan, reset per tahun, constraint unik menolak duplikat, dan salinan menyalin nomor asal', function () {
    [, $resident, $warga] = createHouseholdWithAccountAndResident('num');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $type = createDocTypeForFlow($sekretaris, 'DOM', AttachmentPolicy::None, withFields: false);

    $r1 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Surat 1');
    $r2 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Surat 2');
    $r3 = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Surat 2027');

    app(VerifyDocumentRequest::class)->handle($sekretaris, $r1);
    app(VerifyDocumentRequest::class)->handle($sekretaris, $r2);
    app(VerifyDocumentRequest::class)->handle($sekretaris, $r3);

    $date2026 = Date::create(2026, 12, 12, 10, 0, 0, 'Asia/Makassar');
    $date2027 = Date::create(2027, 1, 5, 9, 0, 0, 'Asia/Makassar');

    $approved1 = app(ApproveDocumentRequest::class)->handle($ketua, $r1, approvedAt: $date2026);
    $approved2 = app(ApproveDocumentRequest::class)->handle($ketua, $r2, approvedAt: $date2026);
    $approved3 = app(ApproveDocumentRequest::class)->handle($ketua, $r3, approvedAt: $date2027);

    expect($approved1->letter_year)->toBe(2026)
        ->and($approved1->letter_sequence)->toBe(1)
        ->and($approved1->letter_number)->toBe('001/DOM/RT66/XII/2026')
        ->and($approved2->letter_year)->toBe(2026)
        ->and($approved2->letter_sequence)->toBe(2)
        ->and($approved2->letter_number)->toBe('002/DOM/RT66/XII/2026')
        ->and($approved3->letter_year)->toBe(2027)
        ->and($approved3->letter_sequence)->toBe(1)
        ->and($approved3->letter_number)->toBe('001/DOM/RT66/I/2027');

    // Constraint unik DB menolak nomor surat ganda untuk kind = baru (savepoint agar transaksi test tetap bersih)
    expect(fn () => DB::transaction(static fn () => DocumentRequest::query()->create([
        'household_id' => $r1->household_id,
        'applicant_resident_id' => $r1->applicant_resident_id,
        'document_type_id' => $type->getKey(),
        'kind' => DocumentRequestKind::Baru,
        'purpose' => 'Duplikat paksa',
        'field_values' => [],
        'status' => DocumentRequestStatus::Disetujui,
        'letter_year' => 2026,
        'letter_sequence' => 1,
        'letter_number' => '001/DOM/RT66/XII/2026',
    ])))->toThrow(QueryException::class);

    // Salinan menyalin nomor surat & snapshot asal tanpa menaikkan penghitung
    $copyRequest = DocumentRequest::query()->create([
        'household_id' => $r1->household_id,
        'applicant_resident_id' => $r1->applicant_resident_id,
        'document_type_id' => $type->getKey(),
        'kind' => DocumentRequestKind::Salinan,
        'source_request_id' => $approved1->getKey(),
        'purpose' => 'Permintaan salinan surat',
        'field_values' => [],
        'status' => DocumentRequestStatus::Diverifikasi,
    ]);

    $approvedCopy = app(ApproveDocumentRequest::class)->handle($ketua, $copyRequest, approvedAt: $date2026);
    expect($approvedCopy->letter_number)->toBe($approved1->letter_number)
        ->and($approvedCopy->letter_sequence)->toBe(1)
        ->and($approvedCopy->applicant_snapshot)->toEqual($approved1->applicant_snapshot);
});

test('matriks otorisasi dan isolasi 404 lintas KK ditegakkan pada seluruh endpoint surat', function () {
    [, $residentA, $wargaA] = createHouseholdWithAccountAndResident('isoA');
    [, , $wargaB] = createHouseholdWithAccountAndResident('isoB');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $bendahara = User::factory()->bendahara()->create();
    $type = createDocTypeForFlow($sekretaris, 'SPG', AttachmentPolicy::None, withFields: false);

    $reqA = app(SubmitDocumentRequest::class)->handle($wargaA, $type, $residentA->public_id, 'Keperluan A');

    // Warga B tidak bisa melihat/mengubah/membatalkan pengajuan KK A -> 404
    $this->actingAs($wargaB)->get(route('dokumen.show', $reqA))->assertNotFound();
    $this->actingAs($wargaB)->put(route('dokumen.update', $reqA), ['purpose' => 'Coba ubah'])->assertNotFound();
    $this->actingAs($wargaB)->post(route('dokumen.cancel', $reqA))->assertNotFound();

    // Warga dan Bendahara ditolak 403 di endpoint pengurus
    foreach ([$wargaA, $bendahara] as $deniedUser) {
        $this->actingAs($deniedUser)->get(route('pengurus.dokumen.index'))->assertForbidden();
        $this->actingAs($deniedUser)->get(route('pengurus.dokumen.show', $reqA))->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.verify', $reqA))->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.revision', $reqA), ['note' => 'x'])->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.reject', $reqA), ['note' => 'x'])->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.approve', $reqA))->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.ready', $reqA))->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.picked-up', $reqA))->assertForbidden();
        $this->actingAs($deniedUser)->post(route('pengurus.dokumen.forwarded-rw', $reqA))->assertForbidden();
    }

    // Sekretaris ditolak pada approve; Ketua ditolak pada aksi khusus Sekretaris
    $this->actingAs($sekretaris)->post(route('pengurus.dokumen.approve', $reqA))->assertForbidden();
    $this->actingAs($ketua)->post(route('pengurus.dokumen.verify', $reqA))->assertForbidden();
    $this->actingAs($ketua)->post(route('pengurus.dokumen.revision', $reqA), ['note' => 'x'])->assertForbidden();
    $this->actingAs($ketua)->post(route('pengurus.dokumen.ready', $reqA))->assertForbidden();
    $this->actingAs($ketua)->post(route('pengurus.dokumen.picked-up', $reqA))->assertForbidden();
    $this->actingAs($ketua)->post(route('pengurus.dokumen.forwarded-rw', $reqA))->assertForbidden();
});

test('kontrak Inertia Dokumen/Index dan Pengurus/Dokumen/Index sesuai pages.md beserta navigasi dan badge', function () {
    [, $resident, $warga] = createHouseholdWithAccountAndResident('idx');
    $sekretaris = User::factory()->sekretaris()->create();
    $ketua = User::factory()->ketua()->create();
    $type = createDocTypeForFlow($sekretaris, 'DOM', AttachmentPolicy::None, withFields: false);

    $req = app(SubmitDocumentRequest::class)->handle($warga, $type, $resident->public_id, 'Domisili bank');

    $this->actingAs($warga)
        ->get(route('dokumen.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dokumen/Index')
            ->has('requests.data', 1)
            ->where('requests.data.0.public_id', $req->public_id)
            ->where('requests.data.0.status', 'diajukan')
            ->has('document_types', 1)
            ->where('can.create', true)
        );

    $this->actingAs($sekretaris)
        ->get(route('pengurus.dokumen.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dokumen/Index')
            ->where('filters.status', 'perlu_tindakan')
            ->where('status_counts.perlu_tindakan', 1)
            ->where('status_counts.diajukan', 1)
            ->has('requests.data', 1)
            ->where('counts.surat_perlu_tindakan', 1)
            ->where('nav.items', fn ($items): bool => in_array('surat.antrian', $items->toArray(), true))
        );

    // Untuk Ketua, status diajukan belum masuk perlu_tindakan sampai diverifikasi
    $this->actingAs($ketua)
        ->get(route('pengurus.dokumen.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Dokumen/Index')
            ->where('status_counts.perlu_tindakan', 0)
            ->has('requests.data', 0)
            ->where('counts.surat_perlu_tindakan', 0)
        );
});
